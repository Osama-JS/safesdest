<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Notification;
use App\Models\Notification_Users;
use App\Models\Settings;
use App\Services\Interfaces\WhatsAppServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WhatsappChatController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_whatsapp_chat')->only(['index', 'getMessages', 'pollMessages', 'widgetSummary', 'markRead', 'streamMedia']);
        $this->middleware('permission:send_whatsapp_chat')->only(['sendMessage', 'sendMedia', 'sendTemplate', 'sendOpenChatTemplate', 'startNewChat']);
    }

    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');
        $activeConversationId = $request->query('conversation_id');

        $query = WhatsappConversation::with(['customer', 'driver', 'lastMessage'])
            ->orderBy('last_message_time', 'desc');

        if ($filter === 'customers') {
            $query->where('user_type', 'customer');
        } elseif ($filter === 'drivers') {
            $query->where('user_type', 'driver');
        } elseif ($filter === 'unread') {
            $query->where('unread_count', '>', 0);
        } elseif ($filter === 'needs_reply') {
            $query->whereHas('lastMessage', function ($mq) {
                $mq->where('direction', 'inbound');
            });
        }

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('phone_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function($cq) use ($search) {
                      $cq->where('name', 'LIKE', "%{$search}%")
                         ->orWhere('email', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('driver', function($dq) use ($search) {
                      $dq->where('name', 'LIKE', "%{$search}%")
                         ->orWhere('email', 'LIKE', "%{$search}%");
                  });
            });
        }

        $conversations = $query->get();

        $needsReplyCount = WhatsappConversation::whereHas('lastMessage', function ($mq) {
            $mq->where('direction', 'inbound');
        })->count();

        $stats = [
            'total_conversations'     => WhatsappConversation::count(),
            'unread_conversations'    => WhatsappConversation::where('unread_count', '>', 0)->count(),
            'unread_messages'         => (int) WhatsappConversation::sum('unread_count'),
            'needs_reply_count'       => $needsReplyCount,
            'messages_sent_today'     => WhatsappMessage::where('direction', 'outbound')->whereDate('created_at', today())->count(),
            'messages_received_today' => WhatsappMessage::where('direction', 'inbound')->whereDate('created_at', today())->count(),
        ];

        // Active approved templates for quick sending
        $approvedTemplates = WhatsappTemplate::where('status', 1)
            ->where(function($q) {
                $q->where('meta_status', 'APPROVED')
                  ->orWhereNull('meta_status');
            })
            ->get();

        return view('admin.whatsapp-chat.index', compact(
            'conversations',
            'stats',
            'filter',
            'search',
            'activeConversationId',
            'approvedTemplates'
        ));
    }

    public function getMessages($id)
    {
        $conversation = WhatsappConversation::with(['customer.wallet', 'driver.wallet'])->findOrFail($id);
        
        // Mark conversation as read
        $conversation->update(['unread_count' => 0]);

        // Mark system notification as read for current user
        if (auth()->check()) {
            try {
                $notifIds = Notification::where('event_key', 'whatsapp_message_received')
                    ->where(function($q) use ($id) {
                        $q->where('action_url', 'LIKE', "%conversation_id={$id}%")
                          ->orWhere('data->conversation_id', $id);
                    })
                    ->pluck('id');

                if ($notifIds->isNotEmpty()) {
                    Notification_Users::where('user_id', auth()->id())
                        ->whereIn('notification_id', $notifIds)
                        ->where('status', false)
                        ->update(['status' => true, 'is_shown' => true]);
                }
            } catch (\Throwable $e) {
                Log::warning('Error marking whatsapp notification as read: ' . $e->getMessage());
            }
        }
        
        $messages = $conversation->messages()->orderBy('created_at', 'asc')->get();

        // 24-hour window status
        $lastInbound = $conversation->lastInboundMessage;
        $isWindowOpen = false;
        $remainingHours = 0;
        $lastInboundTimeFormatted = null;

        if ($lastInbound && $lastInbound->created_at) {
            $diffHours = $lastInbound->created_at->diffInHours(now());
            if ($diffHours < 24) {
                $isWindowOpen = true;
                $remainingHours = 24 - $diffHours;
            }
            $lastInboundTimeFormatted = $lastInbound->created_at->diffForHumans();
        }

        // Build User Profile Info
        $userInfo = [
            'type'           => $conversation->user_type ?? 'unregistered',
            'type_label'     => $conversation->user_type_label,
            'name'           => $conversation->user_name,
            'phone'          => $conversation->phone_number,
            'email'          => null,
            'avatar'         => null,
            'wallet_balance' => 0,
            'tasks_count'    => 0,
            'profile_url'    => null,
            'registered_at'  => null,
        ];

        if ($conversation->user_type === 'customer' && $conversation->customer) {
            $c = $conversation->customer;
            $userInfo['email'] = $c->email;
            $userInfo['avatar'] = $c->image ? asset('storage/' . $c->image) : null;
            $userInfo['wallet_balance'] = $c->wallet ? $c->wallet->balance : 0;
            $userInfo['tasks_count'] = $c->tasks()->count();
            $userInfo['profile_url'] = url("admin/customers/{$c->id}");
            $userInfo['registered_at'] = $c->created_at ? $c->created_at->format('Y-m-d') : null;
        } elseif ($conversation->user_type === 'driver' && $conversation->driver) {
            $d = $conversation->driver;
            $userInfo['email'] = $d->email;
            $userInfo['avatar'] = $d->image ? asset('storage/' . $d->image) : null;
            $userInfo['wallet_balance'] = $d->wallet ? $d->wallet->balance : 0;
            $userInfo['tasks_count'] = $d->tasks()->count();
            $userInfo['profile_url'] = url("admin/drivers/{$d->id}");
            $userInfo['registered_at'] = $d->created_at ? $d->created_at->format('Y-m-d') : null;
        }

        $unreadMessagesTotal = WhatsappConversation::sum('unread_count');
        $unreadConversationsCount = WhatsappConversation::where('unread_count', '>', 0)->count();

        return response()->json([
            'status' => 'success',
            'conversation' => [
                'id'                     => $conversation->id,
                'phone_number'           => $conversation->phone_number,
                'user_name'              => $conversation->user_name,
                'user_type'              => $conversation->user_type,
                'user_type_label'        => $conversation->user_type_label,
                'is_window_open'         => $isWindowOpen,
                'window_remaining_hours' => $remainingHours,
                'last_inbound_time'      => $lastInboundTimeFormatted,
            ],
            'user_info' => $userInfo,
            'unread_stats' => [
                'unread_messages'      => (int) $unreadMessagesTotal,
                'unread_conversations' => (int) $unreadConversationsCount,
            ],
            'messages' => $messages->map(function($msg) {
                return [
                    'id'             => $msg->id,
                    'direction'      => $msg->direction,
                    'message_type'   => $msg->message_type,
                    'content'        => $msg->content,
                    'media_url'          => $msg->media_url,
                    'media_proxy_url'    => $msg->media_url ? route('admin.whatsapp-chat.media', ['messageId' => $msg->id]) : null,
                    'media_download_url' => $msg->media_url ? route('admin.whatsapp-chat.media', ['messageId' => $msg->id, 'download' => 1]) : null,
                    'media_filename'     => $msg->media_filename,
                    'media_mime_type'    => $msg->media_mime_type,
                    'status'         => $msg->status,
                    'error_code'     => $msg->error_code,
                    'time'           => $msg->created_at ? $msg->created_at->format('h:i A') : '',
                    'date'           => $msg->created_at ? $msg->created_at->format('Y-m-d') : '',
                    'is_today'       => $msg->created_at ? $msg->created_at->isToday() : false,
                ];
            })
        ]);
    }

    public function pollMessages($id, Request $request)
    {
        $afterId = (int) $request->query('after_id', 0);
        $conversation = WhatsappConversation::findOrFail($id);

        // Mark as read
        $conversation->update(['unread_count' => 0]);

        $newMessages = $conversation->messages()
            ->where('id', '>', $afterId)
            ->orderBy('created_at', 'asc')
            ->get();

        $unreadMessagesTotal = WhatsappConversation::sum('unread_count');

        return response()->json([
            'status'                 => 'success',
            'has_new'                => $newMessages->count() > 0,
            'is_window_open'         => $conversation->is_window_open,
            'window_remaining_hours' => $conversation->window_remaining_hours,
            'unread_stats' => [
                'unread_messages' => (int) $unreadMessagesTotal,
            ],
            'messages' => $newMessages->map(function($msg) {
                return [
                    'id'             => $msg->id,
                    'direction'      => $msg->direction,
                    'message_type'   => $msg->message_type,
                    'content'        => $msg->content,
                    'media_url'          => $msg->media_url,
                    'media_proxy_url'    => $msg->media_url ? route('admin.whatsapp-chat.media', ['messageId' => $msg->id]) : null,
                    'media_download_url' => $msg->media_url ? route('admin.whatsapp-chat.media', ['messageId' => $msg->id, 'download' => 1]) : null,
                    'media_filename'     => $msg->media_filename,
                    'media_mime_type'    => $msg->media_mime_type,
                    'status'         => $msg->status,
                    'error_code'     => $msg->error_code,
                    'time'           => $msg->created_at ? $msg->created_at->format('h:i A') : '',
                    'date'           => $msg->created_at ? $msg->created_at->format('Y-m-d') : '',
                    'is_today'       => $msg->created_at ? $msg->created_at->isToday() : false,
                ];
            })
        ]);
    }

    public function sendMessage(Request $request, $id, WhatsAppServiceInterface $waService)
    {
        $request->validate([
            'message' => 'required|string|max:4000'
        ]);

        $conversation = WhatsappConversation::findOrFail($id);
        $phone = $conversation->phone_number;

        // Check 24hr window
        if (!$conversation->is_window_open) {
            return response()->json([
                'status'  => 'error',
                'code'    => 'window_closed',
                'message' => 'عذراً، لقد مرت أكثر من 24 ساعة منذ آخر رسالة وردت من العميل. تفرض سياسات ميتا إرسال قالب رسمي أولاً لإعادة فتح نافذة المحادثة.'
            ]);
        }

        // Send direct text message
        $result = $waService->sendTextMessage($phone, $request->message);

        if (is_array($result) && !($result['success'] ?? false)) {
            return response()->json([
                'status'  => 'error',
                'code'    => $result['code'] ?? 'send_failed',
                'message' => $result['message'] ?? 'فشل إرسال الرسالة إلى واتساب'
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'تم إرسال الرسالة بنجاح.',
            'time'    => now()->format('h:i A'),
        ]);
    }

    public function sendMedia(Request $request, $id, WhatsAppServiceInterface $waService)
    {
        $request->validate([
            'file'    => 'required|file|max:20480', // 20MB
            'caption' => 'nullable|string|max:1000',
        ]);

        $conversation = WhatsappConversation::findOrFail($id);
        $phone = $conversation->phone_number;

        if (!$conversation->is_window_open) {
            return response()->json([
                'status'  => 'error',
                'code'    => 'window_closed',
                'message' => 'عذراً، لقد مرت أكثر من 24 ساعة منذ آخر رسالة واردة من الطرف الآخر. يلزم إرسال قالب معتمد أولاً لإعادة فتح النافذة.'
            ]);
        }

        $file = $request->file('file');
        $mime = $file->getMimeType();
        $originalFilename = $file->getClientOriginalName();

        // Determine media type for Saei / WhatsApp
        $mediaType = 'document';
        if (str_starts_with($mime, 'image/')) {
            $mediaType = 'image';
        } elseif (str_starts_with($mime, 'video/')) {
            $mediaType = 'video';
        } elseif (str_starts_with($mime, 'audio/')) {
            $mediaType = 'audio';
        }

        // Store file publicly in whatsapp_media directory
        $path = $file->store('whatsapp_media', 'public');
        $mediaUrl = asset('storage/' . $path);

        $caption = $request->input('caption');

        $result = $waService->sendMediaMessage(
            $phone,
            $mediaType,
            $mediaUrl,
            $caption,
            $originalFilename
        );

        if (is_array($result) && !($result['success'] ?? false)) {
            return response()->json([
                'status'  => 'error',
                'code'    => $result['code'] ?? 'media_failed',
                'message' => $result['message'] ?? 'فشل إرسال الملف المرفق عبر واتساب'
            ]);
        }

        $sentMsg = is_array($result) ? ($result['message'] ?? null) : null;

        return response()->json([
            'status'             => 'success',
            'message'            => 'تم إرسال الملف بنجاح.',
            'id'                 => $sentMsg?->id,
            'media_url'          => $mediaUrl,
            'media_proxy_url'    => $sentMsg ? route('admin.whatsapp-chat.media', ['messageId' => $sentMsg->id]) : $mediaUrl,
            'media_download_url' => $sentMsg ? route('admin.whatsapp-chat.media', ['messageId' => $sentMsg->id, 'download' => 1]) : $mediaUrl,
            'media_filename'     => $originalFilename,
            'media_type'         => $mediaType,
            'media_mime_type'    => $mime,
            'caption'            => $caption,
            'time'               => now()->format('h:i A'),
        ]);
    }

    /**
     * Stream or download WhatsApp media directly from its URL without storing inbound files on disk.
     */
    public function streamMedia(Request $request, $messageId)
    {
        $msg = WhatsappMessage::findOrFail($messageId);
        if (empty($msg->media_url)) {
            abort(404, 'لا يوجد رابط وسائط لهذه الرسالة');
        }

        $url = $msg->media_url;
        $isDownload = $request->boolean('download');
        $mime = $msg->media_mime_type ?: 'application/octet-stream';

        // Determine clean download filename
        $filename = $msg->media_filename;
        if (empty($filename)) {
            $ext = match (true) {
                str_contains($mime, 'jpeg') || str_contains($mime, 'jpg') => 'jpg',
                str_contains($mime, 'png')  => 'png',
                str_contains($mime, 'webp') => 'webp',
                str_contains($mime, 'gif')  => 'gif',
                str_contains($mime, 'mp4')  => 'mp4',
                str_contains($mime, 'webm') => 'webm',
                str_contains($mime, 'ogg') || str_contains($mime, 'opus') => 'ogg',
                str_contains($mime, 'mpeg') || str_contains($mime, 'mp3')  => 'mp3',
                str_contains($mime, 'wav')  => 'wav',
                str_contains($mime, 'pdf')  => 'pdf',
                default => pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: match ($msg->message_type) {
                    'image' => 'jpg',
                    'video' => 'mp4',
                    'audio', 'voice', 'ptt' => 'ogg',
                    default => 'bin',
                },
            };
            $filename = ($msg->message_type ?: 'media') . "_{$msg->id}.{$ext}";
        }

        // If local public storage file, serve/download directly
        $storagePrefix = rtrim(url('storage'), '/') . '/';
        if (str_starts_with($url, $storagePrefix)) {
            $relative = ltrim(substr($url, strlen($storagePrefix)), '/');
            $localPath = storage_path('app/public/' . $relative);
            if (is_file($localPath)) {
                return $isDownload
                    ? response()->download($localPath, $filename)
                    : response()->file($localPath);
            }
        }

        // Remote URL (e.g., lookaside.fbsbx.com) — stream in memory with auth token, never saved to disk
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $isMetaHost = str_contains($host, 'fbsbx.com') || str_contains($host, 'facebook.com');

        $tokens = [];
        if ($isMetaHost) {
            $cloudToken = trim((string) Settings::getValue('whatsapp_cloud_token', env('WHATSAPP_CLOUD_TOKEN', '')));
            $saeiKey    = trim((string) Settings::getValue('saei_api_key', env('SAEI_API_KEY', '')));
            if ($cloudToken !== '') $tokens[] = $cloudToken;
            if ($saeiKey !== '' && $saeiKey !== $cloudToken) $tokens[] = $saeiKey;
        }
        $tokens[] = null; // fallback unauthenticated

        $forwardHeaders = [];
        if ($request->hasHeader('Range')) {
            $forwardHeaders['Range'] = $request->header('Range');
        }

        $upstream = null;
        foreach ($tokens as $token) {
            try {
                $client = Http::timeout(25)->withHeaders($forwardHeaders);
                if (!app()->isProduction()) {
                    $client = $client->withoutVerifying();
                }
                if ($token) {
                    $client = $client->withToken($token);
                }
                $res = $client->get($url);
                if ($res->successful() || $res->status() === 206) {
                    $upstream = $res;
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning('WhatsApp media proxy fetch failed', ['msg_id' => $msg->id, 'error' => $e->getMessage()]);
            }
        }

        if (!$upstream) {
            return response()->json(['message' => 'تعذر تحميل الوسائط أو انتهت صلاحية الرابط'], 410);
        }

        $respMime = $upstream->header('Content-Type') ?: $mime;
        $headers = [
            'Content-Type'  => $respMime,
            'Accept-Ranges' => $upstream->header('Accept-Ranges') ?: 'bytes',
            'Cache-Control' => 'private, max-age=3600',
        ];
        if ($contentRange = $upstream->header('Content-Range')) {
            $headers['Content-Range'] = $contentRange;
        }
        if ($isDownload) {
            $safeName = str_replace(['"', "\r", "\n"], '_', $filename);
            $headers['Content-Disposition'] = 'attachment; filename="' . $safeName . '"';
        } else {
            $headers['Content-Disposition'] = 'inline';
        }

        return response($upstream->body(), $upstream->status(), $headers);
    }

    public function markRead(Request $request, $id, WhatsAppServiceInterface $waService)
    {
        $conversation = WhatsappConversation::findOrFail($id);
        $conversation->update(['unread_count' => 0]);

        // Find last inbound message with saei_message_id
        $lastInbound = $conversation->messages()
            ->where('direction', 'inbound')
            ->whereNotNull('saei_message_id')
            ->latest('id')
            ->first();

        if ($lastInbound && $lastInbound->saei_message_id) {
            $waService->markAsRead($lastInbound->saei_message_id, true);
        }

        return response()->json([
            'status'       => 'success',
            'unread_total' => (int) WhatsappConversation::sum('unread_count')
        ]);
    }

    public function sendTemplate(Request $request, $id, WhatsAppServiceInterface $waService)
    {
        $request->validate([
            'template_name' => 'nullable|string',
            'template_id'   => 'nullable|integer',
            'variables'     => 'nullable|array',
            'language'      => 'nullable|string',
        ]);

        $conversation = WhatsappConversation::findOrFail($id);
        $phone = $conversation->phone_number;

        $template = null;
        if ($request->filled('template_id')) {
            $template = WhatsappTemplate::find($request->template_id);
        }

        if (!$template && $request->filled('template_name')) {
            $template = WhatsappTemplate::where('template_name', $request->template_name)
                ->when($request->filled('language'), fn($q) => $q->where('language', $request->language))
                ->first();
        }

        $templateName = $template ? $template->template_name : $request->template_name;
        $templateLang = $template ? ($template->language ?: 'ar') : ($request->input('language', 'ar'));

        if (empty($templateName)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'يرجى تحديد القالب المراد إرساله.'
            ], 422);
        }

        $variablesInput = $request->input('variables', []);
        $variables = [];
        if (is_array($variablesInput)) {
            ksort($variablesInput);
            $variables = array_values($variablesInput);
        }

        // Validate that required body placeholders are supplied
        if ($template && !empty($template->body_text)) {
            preg_match_all('/\{\{(\d+)\}\}/', $template->body_text, $matches);
            $requiredCount = !empty($matches[1]) ? count(array_unique($matches[1])) : 0;
            $filledCount = count(array_filter($variables, fn($v) => trim((string)$v) !== ''));
            if ($requiredCount > 0 && $filledCount < $requiredCount) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "يتطلب هذا القالب تعبئة {$requiredCount} من المتغيرات قبل الإرسال (تم إدخال {$filledCount})."
                ], 422);
            }
        }

        $result = $waService->sendTemplateMessage($phone, $templateName, $variables, $templateLang);

        if (is_array($result) && !($result['success'] ?? false)) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'] ?? 'فشل إرسال القالب عبر واتساب'
            ]);
        }

        return response()->json([
            'status'        => 'success',
            'template_name' => $templateName,
            'message'       => "تم إرسال القالب ({$templateName}) بنجاح وإعادة تفعيل المحادثة.",
            'time'          => now()->format('h:i A')
        ]);
    }

    public function sendOpenChatTemplate($id, WhatsAppServiceInterface $waService)
    {
        $conversation = WhatsappConversation::findOrFail($id);
        $phone = $conversation->phone_number;

        // Try open_chat, or fallback to first active approved template
        $template = WhatsappTemplate::where('purpose', 'open_chat')
            ->where('status', 1)
            ->first();

        if (!$template) {
            $template = WhatsappTemplate::where('status', 1)
                ->where(function($q) {
                    $q->where('meta_status', 'APPROVED')
                      ->orWhereNull('meta_status');
                })
                ->first();
        }

        if (!$template) {
            return response()->json([
                'status'  => 'error',
                'message' => 'لا توجد قوالب نشطة معتمدة في النظام لإرسالها.'
            ]);
        }

        $result = $waService->sendTemplateMessage($phone, $template->template_name, []);

        if (is_array($result) && !($result['success'] ?? false)) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'] ?? 'فشل إرسال القالب'
            ]);
        }

        return response()->json([
            'status'        => 'success',
            'template_name' => $template->template_name,
            'message'       => "تم إرسال القالب ({$template->template_name}) بنجاح لفتح المحادثة.",
            'time'          => now()->format('h:i A')
        ]);
    }

    public function startNewChat(Request $request, WhatsAppServiceInterface $waService)
    {
        $request->validate([
            'phone'         => 'required|string',
            'template_name' => 'required|string',
        ]);

        // Clean phone
        $phone = preg_replace('/[^0-9]/', '', $request->phone);
        if (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        }
        if (str_starts_with($phone, '05') && strlen($phone) === 10) {
            $phone = '966' . substr($phone, 1);
        }

        if (empty($phone)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'يرجى إدخال رقم هاتف صحيح.'
            ]);
        }

        // Auto-resolve user (Customer or Driver)
        $resolved = $this->resolveUserByPhone($phone);

        // Find or create conversation
        $conversation = WhatsappConversation::findOrCreateByPhone(
            $phone,
            [
                'user_type'    => $resolved['user_type'],
                'user_id'      => $resolved['user_id'],
            ]
        );

        if (!$conversation->user_id && $resolved['user_id']) {
            $conversation->update([
                'user_type' => $resolved['user_type'],
                'user_id'   => $resolved['user_id'],
            ]);
        }

        // Send the template message
        $result = $waService->sendTemplateMessage($phone, $request->template_name, []);

        if (is_array($result) && !($result['success'] ?? false)) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'] ?? 'فشل إرسال القالب عبر واتساب'
            ]);
        }

        return response()->json([
            'status'          => 'success',
            'message'         => 'تم إرسال القالب وبدء المحادثة بنجاح.',
            'conversation_id' => $conversation->id
        ]);
    }

    protected function resolveUserByPhone(string $phone): array
    {
        $variations = [$phone, '+' . $phone];

        if (str_starts_with($phone, '966') && strlen($phone) === 12) {
            $local = '0' . substr($phone, 3);
            $bare  = substr($phone, 3);
            $variations[] = $local;
            $variations[] = $bare;
        } elseif (str_starts_with($phone, '05') && strlen($phone) === 10) {
            $intl = '966' . substr($phone, 1);
            $variations[] = $intl;
            $variations[] = '+' . $intl;
        }

        // 1. Check Customer
        $customer = Customer::where(function ($q) use ($variations, $phone) {
            $q->whereIn('phone', $variations)
              ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '(', '') = ?", [$phone]);
        })->first();

        if ($customer) {
            return [
                'user_type'  => 'customer',
                'user_id'    => $customer->id,
                'name'       => $customer->name,
                'type_label' => 'عميل',
            ];
        }

        // 2. Check Driver
        $driver = Driver::where(function ($q) use ($variations, $phone) {
            $q->whereIn('phone', $variations)
              ->orWhereIn('whatsapp_number', $variations)
              ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '(', '') = ?", [$phone])
              ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(whatsapp_number, '-', ''), ' ', ''), '+', ''), '(', '') = ?", [$phone]);
        })->first();

        if ($driver) {
            return [
                'user_type'  => 'driver',
                'user_id'    => $driver->id,
                'name'       => $driver->name,
                'type_label' => 'سائق',
            ];
        }

        return [
            'user_type'  => null,
            'user_id'    => null,
            'name'       => null,
            'type_label' => 'غير مسجل',
        ];
    }

    /**
     * Get lightweight summary data for the floating chat widget
     */
    public function widgetSummary(Request $request)
    {
        $search = $request->query('search');
        $filter = $request->query('filter', 'all');

        $query = WhatsappConversation::with(['customer', 'driver', 'lastMessage'])
            ->orderBy('last_message_time', 'desc');

        if ($filter === 'customers') {
            $query->where('user_type', 'customer');
        } elseif ($filter === 'drivers') {
            $query->where('user_type', 'driver');
        } elseif ($filter === 'unread') {
            $query->where('unread_count', '>', 0);
        } elseif ($filter === 'needs_reply') {
            $query->whereHas('lastMessage', function ($mq) {
                $mq->where('direction', 'inbound');
            });
        }

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('phone_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function($cq) use ($search) {
                      $cq->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('driver', function($dq) use ($search) {
                      $dq->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        $conversations = $query->limit(60)->get()->map(function($c) {
            $avatar = null;
            if ($c->user_type === 'customer' && $c->customer && $c->customer->image) {
                $avatar = asset('storage/' . $c->customer->image);
            } elseif ($c->user_type === 'driver' && $c->driver && $c->driver->image) {
                $avatar = asset('storage/' . $c->driver->image);
            }

            // Check 24h window
            $lastInbound = $c->lastInboundMessage;
            $isWindowOpen = false;
            if ($lastInbound && $lastInbound->created_at) {
                $isWindowOpen = $lastInbound->created_at->diffInHours(now()) < 24;
            }

            $lastDirection = $c->lastMessage?->direction;

            return [
                'id' => $c->id,
                'phone_number' => $c->phone_number,
                'user_name' => $c->user_name,
                'user_type' => $c->user_type ?? 'unregistered',
                'user_type_label' => $c->user_type_label,
                'avatar' => $avatar,
                'last_message_preview' => $c->last_message_preview,
                'last_message_time' => $c->last_message_time ? $c->last_message_time->diffForHumans(null, true) : '',
                'unread_count' => (int) $c->unread_count,
                'needs_reply' => ($lastDirection === 'inbound'),
                'is_window_open' => $isWindowOpen,
            ];
        });

        $unreadTotal = (int) WhatsappConversation::sum('unread_count');
        $unreadConversations = (int) WhatsappConversation::where('unread_count', '>', 0)->count();
        $needsReplyCount = (int) WhatsappConversation::whereHas('lastMessage', function ($mq) {
            $mq->where('direction', 'inbound');
        })->count();

        // Get approved templates for quick sending
        $approvedTemplates = WhatsappTemplate::where('status', 1)
            ->where(function($q) {
                $q->where('meta_status', 'APPROVED')->orWhereNull('meta_status');
            })
            ->get(['id', 'template_name', 'category', 'language', 'body_text'])
            ->map(function($t) {
                return [
                    'id' => $t->id,
                    'name' => $t->template_name,
                    'category' => $t->category,
                    'language' => $t->language,
                    'body' => $t->body_text,
                ];
            });

        return response()->json([
            'status' => 'success',
            'unread_total' => $unreadTotal,
            'unread_conversations' => $unreadConversations,
            'needs_reply_count' => $needsReplyCount,
            'conversations' => $conversations,
            'approved_templates' => $approvedTemplates,
        ]);
    }
}
