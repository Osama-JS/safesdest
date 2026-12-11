<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ClearancePermitRecipient;
use Illuminate\Http\Request;

class ClearancePermitRecipientsController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_clearance_recipients')->only(['index', 'getData', 'logs']);
        $this->middleware('permission:save_clearance_recipients')->only(['store', 'update', 'toggle']);
        $this->middleware('permission:delete_clearance_recipients')->only(['destroy']);
    }

    public function index()
    {
        return view('admin.clearance-recipients.index');
    }

    public function getData(Request $request)
    {
        $columns = [
            1 => 'id',
            2 => 'name',
            3 => 'emails',
            4 => 'whatsapp_numbers',
            5 => 'document_types',
            6 => 'is_active',
            7 => 'created_at',
        ];

        $totalData = ClearancePermitRecipient::count();
        $limit = (int) ($request->input('length') ?? 10);
        $start = (int) ($request->input('start') ?? 0);
        $order = $columns[$request->input('order.0.column')] ?? 'id';
        $dir = $request->input('order.0.dir') ?? 'desc';

        $search = trim((string) ($request->input('searchFilter') ?: $request->input('search.value', '')));
        $statusFilter = $request->input('status');
        $docTypeFilter = $request->input('doc_type');

        $query = ClearancePermitRecipient::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('title', 'LIKE', "%{$search}%")
                  ->orWhereRaw('CAST(id AS TEXT) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('CAST(emails AS TEXT) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('CAST(whatsapp_numbers AS TEXT) LIKE ?', ["%{$search}%"]);
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        if (in_array($docTypeFilter, ['clearance', 'permit'], true)) {
            $query->whereJsonContains('document_types', $docTypeFilter);
        }

        $totalFiltered = (clone $query)->count();

        $items = (clone $query)
            ->offset($start)
            ->limit($limit > 0 ? $limit : 10)
            ->orderBy($order, $dir)
            ->get();

        $data = [];
        $fakeId = $start;
        foreach ($items as $r) {
            $data[] = [
                'id'               => $r->id,
                'fake_id'          => ++$fakeId,
                'name'             => $r->name,
                'title'            => $r->title,
                'emails'           => array_values((array) $r->emails),
                'whatsapp_numbers' => array_values((array) $r->whatsapp_numbers),
                'document_types'   => array_values((array) $r->document_types),
                'notes'            => $r->notes,
                'is_active'        => (bool) $r->is_active,
                'created_at'       => $r->created_at ? $r->created_at->format('Y-m-d H:i') : '—',
            ];
        }

        return response()->json([
            'draw'            => intval($request->input('draw')),
            'recordsTotal'    => $totalData,
            'recordsFiltered' => $totalFiltered,
            'code'            => 200,
            'data'            => $data,
            'summary'         => [
                'total'           => $totalData,
                'total_active'    => ClearancePermitRecipient::where('is_active', true)->count(),
                'total_clearance' => ClearancePermitRecipient::whereJsonContains('document_types', 'clearance')->count(),
                'total_permit'    => ClearancePermitRecipient::whereJsonContains('document_types', 'permit')->count(),
            ],
        ]);
    }

    public function logs(Request $request)
    {
        $logs = \App\Models\TaskDriverDocumentLog::with(['driver:id,name', 'sender:id,name'])
            ->when($request->recipient_id, fn($q, $v) => $q->where('recipient_id', $v))
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn($l) => [
                'id'        => $l->id,
                'task_id'   => $l->task_id,
                'driver'    => $l->driver?->name ?? ('#' . $l->driver_id),
                'recipient' => $l->recipient_name,
                'type'      => \App\Services\DriverDocumentService::typeLabel($l->document_type),
                'channel'   => $l->channel,
                'status'    => $l->status,
                'error'     => $l->error_message,
                'sender'    => $l->sender?->name ?? '-',
                'date'      => $l->created_at?->format('Y-m-d H:i'),
            ]);

        return response()->json(['status' => 1, 'data' => $logs]);
    }

    protected function validated(Request $request): array
    {
        $request->validate([
            'name'               => 'required|string|max:150',
            'title'              => 'nullable|string|max:150',
            'emails'             => 'nullable',
            'whatsapp_numbers'   => 'nullable',
            'document_types'     => 'required|array|min:1',
            'document_types.*'   => 'in:clearance,permit',
            'notes'              => 'nullable|string|max:1000',
            'is_active'          => 'nullable|boolean',
        ], [
            'name.required'           => 'اسم الشخص مطلوب.',
            'document_types.required' => 'حدد نوع الملف (فسح أو تصريح) واحد على الأقل.',
        ]);

        $normalizeList = function ($raw) {
            if (is_array($raw)) {
                return collect($raw)->map(fn($x) => trim((string) $x))->filter()->unique()->values()->all();
            }
            return collect(preg_split('/[\s,;،\n\r]+/u', (string) $raw, -1, PREG_SPLIT_NO_EMPTY))
                ->map(fn($x) => trim($x))->filter()->unique()->values()->all();
        };

        $emails = $normalizeList($request->input('emails'));
        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                abort(response()->json(['status' => 0, 'message' => "البريد الإلكتروني غير صالح: {$email}"], 422));
            }
        }

        $phones = collect($normalizeList($request->input('whatsapp_numbers')))
            ->map(fn($p) => preg_replace('/[^0-9+]/', '', $p))
            ->filter(fn($p) => strlen(preg_replace('/\D/', '', $p)) >= 8)
            ->unique()->values()->all();

        if (empty($emails) && empty($phones)) {
            abort(response()->json(['status' => 0, 'message' => 'يجب إدخال بريد إلكتروني أو رقم واتساب واحد على الأقل.'], 422));
        }

        return [
            'name'             => trim($request->name),
            'title'            => $request->title,
            'emails'           => $emails,
            'whatsapp_numbers' => $phones,
            'document_types'   => array_values($request->input('document_types')),
            'notes'            => $request->notes,
            'is_active'        => $request->boolean('is_active', true),
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $recipient = ClearancePermitRecipient::create($data);

        return response()->json(['status' => 1, 'message' => 'تمت إضافة الشخص بنجاح.', 'id' => $recipient->id]);
    }

    public function update(Request $request, $id)
    {
        $recipient = ClearancePermitRecipient::findOrFail($id);
        $recipient->update($this->validated($request));

        return response()->json(['status' => 1, 'message' => 'تم تحديث بيانات الشخص بنجاح.']);
    }

    public function toggle($id)
    {
        $recipient = ClearancePermitRecipient::findOrFail($id);
        $recipient->update(['is_active' => !$recipient->is_active]);

        return response()->json(['status' => 1, 'is_active' => $recipient->is_active]);
    }

    public function destroy($id)
    {
        ClearancePermitRecipient::findOrFail($id)->delete();
        return response()->json(['status' => 1, 'message' => 'تم حذف الشخص بنجاح.']);
    }
}
