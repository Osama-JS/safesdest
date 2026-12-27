<?php

namespace App\Http\Controllers\admin;

use Exception;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\Form_Template;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Form_Field;
use App\Models\mongo\mUsers;
use App\Models\Settings;
use App\Models\Teams;
use App\Models\User_Teams;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;
use App\Helpers\FileHelper;
use App\Services\AdminNotificationDispatcher;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class UsersController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_admins', ['only' => ['index', 'getData', 'edit']]);
        $this->middleware('permission:save_admins', ['only' => ['store']]);
        $this->middleware('permission:status_admins', ['only' => ['chang_status', 'resetPass']]);
        $this->middleware('permission:delete_admins', ['only' => ['destroy']]);
        $this->middleware('permission:transaction_beneficiaries_wallet', ['only' => ['updateWalletDebtCeiling']]);
    }

    public function index()
    {
        $users = User::where('status', '!=', 'deleted')
            ->where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            })
            ->get();
        $userCount = $users->count();
        $activeCount = $users->where('status', 'active')->count();
        $inactiveCount =  $users->where('status', 'inactive')->count();
        $pendingCount =  $users->where('status', 'pending')->count();

        $templates = Form_Template::all();
        $roles = Role::where('guard_name', 'web')->get();
        $teams_ids = User_Teams::select('team_id')->get();
        $teams = Teams::all();
        $customers = Customer::where('status', 'active')->get();
        $user_template = Settings::where('key', 'user_template')->first();

        $banks = \App\Models\Bank::where('is_active', true)->orderBy('name')->get();

        return view('admin.users.index', [
          'totalUser' => $userCount,
          'active' => $activeCount,
          'inactive' => $inactiveCount,
          'pending' => $pendingCount,
          'roles' => $roles,
          'teams' => $teams,
          'templates' => $templates,
          'user_template' => $user_template,
          'customers' => $customers,
          'banks' => $banks
        ]);
    }

    public function getData(Request $request)
    {
        // If requesting all users for select dropdown
        if ($request->has('all')) {
            $users = User::select('id', 'name')
                ->where(function($q) {
                    $q->where('investor', '!=', 1)->orWhereNull('investor');
                })
                ->get();
            return response()->json(['data' => $users]);
        }

        $columns = [
          1 => 'id',
          2 => 'name',
          3 => 'email',
          4 => 'phone',
          5 => 'role',
          6 => 'status',
          6 => 'reset',
        ];

        $search = [];

        $totalData = User::where(function($q) {
            $q->where('investor', '!=', 1)->orWhereNull('investor');
        })->count();

        $totalFiltered = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        if (empty($request->input('search.value'))) {
            $users = User::where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            })
              ->offset($start)
              ->limit($limit)
              ->orderBy($order, $dir)
              ->get();
        } else {
            $search = $request->input('search.value');

            $baseQuery = User::where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            });

            $users = (clone $baseQuery)->where(function($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                  ->orWhere('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            })
              ->offset($start)
              ->limit($limit)
              ->orderBy($order, $dir)
              ->get();

            $totalFiltered = (clone $baseQuery)->where(function($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                  ->orWhere('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            })
              ->count();
        }

        $data = [];

        if (!empty($users)) {
            // providing a dummy id instead of database ids
            $ids = $start;

            foreach ($users as $user) {
                $nestedData['id'] = $user->id;
                $nestedData['fake_id'] = ++$ids;
                $nestedData['name'] = $user->name;
                $nestedData['email'] = $user->email;
                $nestedData['phone'] = $user->phone_code . $user->phone;
                $nestedData['role'] = $user->role->name ?? '';
                $nestedData['status'] = $user->status;
                $nestedData['balance'] = $user->userWallet->balance ?? 0;
                $nestedData['has_wallet'] = (bool) $user->userWallet;
                $nestedData['debt_ceiling'] = (float) ($user->userWallet?->debt_ceiling ?? 0);
                $nestedData['reset_password'] = $user->reset_password;
                $nestedData['can_view_wallet'] = Auth::user()->can('view_beneficiaries_wallet');
                $nestedData['can_edit_debt_ceiling'] = Auth::user()->can('transaction_beneficiaries_wallet');

                $data[] = $nestedData;
            }
        }

        return response()->json([
          'draw' => intval($request->input('draw')),
          'recordsTotal' => intval($totalData),
          'recordsFiltered' => intval($totalFiltered),
          'code' => 200,
          'data' => $data,
          'summary' => [
            'total' => User::where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            })->count(),
            'total_active' => User::where('status', 'active')->where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            })->count(),
            'total_inactive' => User::where('status', 'inactive')->where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            })->count(),
            'total_pending' => User::where('status', 'pending')->where(function($q) {
                $q->where('investor', '!=', 1)->orWhereNull('investor');
            })->count(),
            'edit_permission' => auth()->user()->can('save_admins'),
            'delete_permission' => auth()->user()->can('delete_admins'),
          ]
        ]);
    }

    public function chang_status(Request $req)
    {

        $validator = Validator::make($req->all(), [
          'id' => 'required|exists:users,id',
          'status' => 'required',
        ], [
          'id.required' => __('The user id is required.'),
          'id.exists' => __('The selected user does not exist.'),
          'status.required' => __('The status field is required.'),
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $validator->errors()]);
        }

        try {
            $done = User::find($req->id)->update(['status' => $req->status]);

            if (!$done) {
                return response()->json(['status' =>  2, 'type' => 'error', 'message' => __('Error to Change user Status')]);
            }
            return response()->json(['status' => 1, 'type' => 'success', 'message' => __('User Status changed')]);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }

    public function resetPass(Request $req)
    {
        $find = User::findOrFail($req->id);
        if (!$find) {
            return response()->json(['status' => 2, 'error' => __('User not found')]);
        }
        $status = $find->reset_password == 1 ? 0 : 1;
        $done = User::find($req->id)->update([
          'reset_password' => $status
        ]);
        if (!$done) {
            return response()->json(['status' => 2, 'error' => __('Error to change reset password  status')]);
        }
        return response()->json(['status' => 1, 'success' => $status]);
    }

    public function edit($id): JsonResponse
    {
        $data = User::findOrFail($id);
        $data->teamsIds = $data->teams()->pluck('team_id');
        $data->customersIds = $data->customers()->pluck('customer_id');
        $fields = Form_Field::where('form_template_id', $data->form_template_id)->get();

        $data->fields =  $fields;

        return response()->json($data);
    }

    public function store(Request $req)
    {
        $req->merge([
                 'iban_number' => preg_replace('/\s+/', '', $req->iban_number),
             ]);

        $rules = [
          'name'        => 'required',
          'email'       => 'required|unique:users,email,' . ($req->id ?? 0),
          'phone'       => 'required|unique:users,phone,' . ($req->id ?? 0),
          'password'    => 'required_without:id|same:confirm-password',
          'role'        => 'required|exists:roles,id',
          'teams'       => 'nullable|array',
          'customers'   => 'nullable|array',
          'template'    => 'nullable|exists:form_templates,id',
          // Bank details validation rules
          'bank_name'               => 'nullable|string|max:255',
          'custom_bank_name'        => 'nullable|string|max:255',
          'account_number'          => 'nullable|string|min:8|max:30|regex:/^[0-9]+$/',
          'iban_number'             => 'nullable|string|size:24|regex:/^SA[0-9]{22}$/',
          'bic_code'                => 'nullable|string|max:20',
          'beneficiary_name'        => 'nullable|string|max:255',
          'bank_address1'           => 'nullable|string|max:255',
          'bank_address2'           => 'nullable|string|max:255',
          'bank_city'               => 'nullable|string|max:255',
          'bank_country'            => 'nullable|string|max:10',
          'commission_start_date'   => 'nullable|date',
        ];

        $messages = [
          'name.required' => __('The name field is required.'),
          'email.required' => __('The email field is required.'),
          'email.unique' => __('The email has already been taken.'),
          'phone.required' => __('The phone field is required.'),
          'phone.unique' => __('The phone has already been taken.'),
          'password.required_without' => __('The password field is required.'),
          'password.same' => __('The password and confirmation must match.'),
          'role.required' => __('The user role is required.'),
          'role.exists' => __('The selected role is invalid.'),
          'teams.array' => __('Teams must be an array.'),
          'customers.array' => __('Customers must be an array.'),
          'template.exists' => __('The selected template is invalid.'),
        ];

        if ($req->filled('template')) {
            $fields = Form_Field::where('form_template_id', $req->template)->get();
            foreach ($fields as $field) {
                $fieldKey = 'additional_fields.' . $field->name;
                $rules[$fieldKey] = [];

                // لا نضع required للحقول المركبة هنا
                if (!$req->filled('id') && $field->required && !in_array($field->type, ['file_expiration_date', 'file_with_text'])) {
                    $rules[$fieldKey][] = 'required';
                    $messages["$fieldKey.required"] = __('The :label field is required.', ['label' => $field->label]);
                }

                switch ($field->type) {
                    case 'text':
                        $rules[$fieldKey][] = 'string';
                        break;
                    case 'number':
                        $rules[$fieldKey][] = 'numeric';
                        break;
                    case 'url':
                        $rules[$fieldKey][] = 'url';
                        break;
                    case 'date':
                        $rules[$fieldKey][] = 'date';
                        break;
                    case 'file':
                        $rules[$fieldKey][] = 'file';
                        $rules[$fieldKey][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey][] = 'max:10240';
                        break;
                    case 'image':
                        $rules[$fieldKey][] = 'image';
                        $rules[$fieldKey][] = 'mimes:jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey][] = 'max:5120';
                        break;
                    case 'file_expiration_date':
                        // إزالة القاعدة العامة للحقل الأساسي
                        unset($rules[$fieldKey]);

                        // قواعد الملف
                        $rules[$fieldKey . '_file'] = [];
                        $rules[$fieldKey . '_file'][] = 'file';
                        $rules[$fieldKey . '_file'][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey . '_file'][] = 'max:10240';

                        // قواعد تاريخ الانتهاء
                        $rules[$fieldKey . '_expiration'] = [];
                        $rules[$fieldKey . '_expiration'][] = 'nullable';
                        $rules[$fieldKey . '_expiration'][] = 'date';
                        $rules[$fieldKey . '_expiration'][] = 'after_or_equal:today';

                        // إذا الحقل مطلوب
                        if ($field->required) {
                            if (!$req->filled('id')) {
                                // عند الإنشاء: الملف مطلوب
                                $rules[$fieldKey . '_file'][] = 'required';
                                $rules[$fieldKey . '_expiration'][] = 'required';
                                $messages[$fieldKey . '_file.required'] = __('The :label file is required.', ['label' => $field->label]);
                                $messages[$fieldKey . '_expiration.required'] = __('The expiration date for :label is required.', ['label' => $field->label]);
                            } else {
                                // عند التحديث: إذا تم رفع ملف جديد، تاريخ الانتهاء مطلوب
                                if ($req->hasFile("additional_fields.{$field->name}_file")) {
                                    $rules[$fieldKey . '_expiration'][] = 'required';
                                    $messages[$fieldKey . '_expiration.required'] = __('The expiration date for :label is required.', ['label' => $field->label]);
                                }
                            }
                        }

                        // قاعدة مهمة: إذا تم رفع ملف، التاريخ مطلوب (حتى لو الحقل غير مطلوب)
                        if ($req->hasFile("additional_fields.{$field->name}_file")) {
                            $rules[$fieldKey . '_expiration'][] = 'required';
                            $messages[$fieldKey . '_expiration.required'] = __('The expiration date for :label is required when file is uploaded.', ['label' => $field->label]);
                        }

                        // إضافة رسائل إضافية
                        $messages[$fieldKey . '_file.file'] = __('The :label must be a valid file.', ['label' => $field->label]);
                        $messages[$fieldKey . '_file.mimes'] = __('The :label must be a file of type: pdf, doc, docx, xls, xlsx, txt, csv, jpeg, png, jpg, webp, gif.', ['label' => $field->label]);
                        $messages[$fieldKey . '_file.max'] = __('The :label file size must not exceed 10MB.', ['label' => $field->label]);
                        $messages[$fieldKey . '_expiration.date'] = __('The expiration date for :label must be a valid date.', ['label' => $field->label]);
                        $messages[$fieldKey . '_expiration.after_or_equal'] = __('The expiration date for :label must be today or a future date.', ['label' => $field->label]);

                        break;

                    case 'file_with_text':
                        // إزالة القاعدة العامة للحقل الأساسي
                        unset($rules[$fieldKey]);

                        // قواعد الملف
                        $rules[$fieldKey . '_file'] = [];
                        $rules[$fieldKey . '_file'][] = 'file';
                        $rules[$fieldKey . '_file'][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey . '_file'][] = 'max:10240';

                        // قواعد النص/الرقم
                        $rules[$fieldKey . '_text'] = [];
                        $rules[$fieldKey . '_text'][] = 'nullable';
                        $rules[$fieldKey . '_text'][] = 'string';
                        $rules[$fieldKey . '_text'][] = 'max:255';

                        // إذا الحقل مطلوب
                        if ($field->required) {
                            if (!$req->filled('id')) {
                                // عند الإنشاء: الملف مطلوب
                                $rules[$fieldKey . '_file'][] = 'required';
                                $rules[$fieldKey . '_text'][] = 'required';
                                $messages[$fieldKey . '_file.required'] = __('The :label file is required.', ['label' => $field->label]);
                                $messages[$fieldKey . '_text.required'] = __('The text field for :label is required.', ['label' => $field->label]);
                            } else {
                                // عند التحديث: إذا تم رفع ملف جديد، النص مطلوب
                                if ($req->hasFile("additional_fields.{$field->name}_file")) {
                                    $rules[$fieldKey . '_text'][] = 'required';
                                    $messages[$fieldKey . '_text.required'] = __('The text field for :label is required.', ['label' => $field->label]);
                                }
                            }
                        }

                        // قاعدة مهمة: إذا تم رفع ملف، النص مطلوب (حتى لو الحقل غير مطلوب)
                        if ($req->hasFile("additional_fields.{$field->name}_file")) {
                            $rules[$fieldKey . '_text'][] = 'required';
                            $messages[$fieldKey . '_text.required'] = __('The text field for :label is required when file is uploaded.', ['label' => $field->label]);
                        }

                        // إضافة رسائل إضافية
                        $messages[$fieldKey . '_file.file'] = __('The :label must be a valid file.', ['label' => $field->label]);
                        $messages[$fieldKey . '_file.mimes'] = __('The :label must be a file of type: pdf, doc, docx, xls, xlsx, txt, csv, jpeg, png, jpg, webp, gif.', ['label' => $field->label]);
                        $messages[$fieldKey . '_file.max'] = __('The :label file size must not exceed 10MB.', ['label' => $field->label]);
                        $messages[$fieldKey . '_text.string'] = __('The text field for :label must be a valid text.', ['label' => $field->label]);
                        $messages[$fieldKey . '_text.max'] = __('The text field for :label must not exceed 255 characters.', ['label' => $field->label]);

                        break;

                    default:
                        if (!$field->required) {
                            $rules[$fieldKey][] = 'nullable';
                        }
                        $rules[$fieldKey][] = 'string';
                        break;
                }
            }
        }

        $validator = Validator::make($req->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()]);
        }

        DB::beginTransaction();
        $filesToDelete = [];

        try {
            $data = [
              'name'       => $req->name,
              'email'      => $req->email,
              'phone'      => $req->phone,
              'phone_code' => $req->phone_code,
              'role_id'    => $req->role,
              // Bank details processing
              'bank_name' => $req->bank_name === 'other' ? $req->custom_bank_name : $req->bank_name,
              'account_number' => $req->account_number,
              'iban_number' => $req->iban_number ? str_replace(' ', '', $req->iban_number) : null,
              'bic_code' => $req->bic_code,
              'beneficiary_name' => $req->beneficiary_name,
              'bank_address1' => $req->bank_address1,
              'bank_address2' => $req->bank_address2,
              'bank_city' => $req->bank_city,
              'bank_country' => $req->bank_country,
              'commission_start_date' => $req->commission_start_date,
            ];

            if ($req->filled('password')) {
                $data['password'] = Hash::make($req->password);
            }

            $structuredFields = [];
            $oldAdditionalData = [];
            $oldCommissionStartDate = null;
            $isUpdate = $req->filled('id');

            if ($isUpdate) {
                $user = User::findOrFail($req->id);
                if (!$user) {
                    return response()->json(['status' => 2, 'error' => __('Can not find the selected user')]);
                }

                $oldCommissionStartDate = $user->commission_start_date
                    ? Carbon::parse($user->commission_start_date)->format('Y-m-d')
                    : null;

                $oldAdditionalData = $user->additional_data ?? [];

                if ($user->form_template_id && $user->form_template_id != $req->template) {
                    foreach ($oldAdditionalData as $field) {
                        if (in_array($field['type'], ['file', 'image'])) {
                            $filesToDelete[] = $field['value'];
                        }
                    }
                }
            }

            if ($req->filled('template')) {
                $data['form_template_id'] = $req->template;
                $template = Form_Template::with('fields')->find($req->template);

                foreach ($template->fields as $field) {
                    $fieldName = $field->name;
                    $fieldType = $field->type;

                    if ($field->type === 'file_expiration_date') {
                        $fileFieldName = $fieldName . '_file';
                        $expirationFieldName = $fieldName . '_expiration';

                        // معالجة الملف
                        if ($req->hasFile("additional_fields.$fileFieldName")) {
                            // حذف الملف القديم إذا موجود
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                $filesToDelete[] = $oldAdditionalData[$fieldName]['value'];
                            }
                            $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'customers/files');

                            $structuredFields[$fieldName] = [
                              'label' => $field->label,
                              'value' => $path,
                              'expiration' => $req->input("additional_fields.$expirationFieldName"),
                              'type'  => $field->type,
                            ];
                        } else {
                            // في حال لم يتم رفع ملف جديد، نحتفظ بالبيانات القديمة مع تحديث تاريخ الانتهاء إذا تم تغييره
                            if (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                                if ($req->filled("additional_fields.$expirationFieldName")) {
                                    $structuredFields[$fieldName]['expiration'] = $req->input("additional_fields.$expirationFieldName");
                                }
                            }
                        }
                    } elseif ($field->type === 'file_with_text') {
                        $fileFieldName = $fieldName . '_file';
                        $textFieldName = $fieldName . '_text';

                        // معالجة الملف
                        if ($req->hasFile("additional_fields.$fileFieldName")) {
                            // حذف الملف القديم إذا موجود
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                $filesToDelete[] = $oldAdditionalData[$fieldName]['value'];
                            }
                            $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'users/files');

                            $structuredFields[$fieldName] = [
                              'label' => $field->label,
                              'value' => $path,
                              'text' => $req->input("additional_fields.$textFieldName"),
                              'type'  => $field->type,
                            ];
                        } else {
                            // في حال لم يتم رفع ملف جديد، نحتفظ بالبيانات القديمة مع تحديث النص إذا تم تغييره
                            if (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                                if ($req->filled("additional_fields.$textFieldName")) {
                                    $structuredFields[$fieldName]['text'] = $req->input("additional_fields.$textFieldName");
                                }
                            }
                        }
                    } elseif (in_array($fieldType, ['file', 'image'])) {
                        if ($req->hasFile("additional_fields.$fieldName")) {
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                $filesToDelete[] = $oldAdditionalData[$fieldName]['value'];
                            }

                            $path = FileHelper::uploadFile($req->file("additional_fields.$fieldName"), 'users/files');

                            $structuredFields[$fieldName] = [
                              'label' => $field->label,
                              'value' => $path,
                              'type'  => $fieldType,
                            ];
                        } elseif (isset($oldAdditionalData[$fieldName])) {
                            $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                        }
                    } else {
                        if ($req->has("additional_fields.$fieldName")) {
                            $structuredFields[$fieldName] = [
                              'label' => $field->label,
                              'value' => $req->input("additional_fields.$fieldName"),
                              'type'  => $fieldType,
                            ];
                        }
                    }
                }

                $data['additional_data'] = $structuredFields;
            }
            if ($req->filled('id')) {
                // تحديث بيانات المستخدم
                $user->update($data);

                // تحديث العملاء المرتبطين
                $user->customers()->sync($req->customers ?? []);
            } else {
                // إنشاء مستخدم جديد
                $user = User::create($data);

                // ربط العملاء مباشرة
                $user->customers()->sync($req->customers ?? []);
            }

            // ربط المستخدم مع الفرق
            $user->teams()->sync($req->teams ?? []);

            $role = Role::find($req->role);
            $user->syncRoles([$role->name]);

            DB::commit();

            $newCommissionStartDate = $req->filled('commission_start_date')
                ? Carbon::parse($req->commission_start_date)->format('Y-m-d')
                : null;

            if ($isUpdate && $oldCommissionStartDate !== $newCommissionStartDate) {
                $actorName = Auth::user()?->name ?? 'النظام';
                $oldLabel = $oldCommissionStartDate ?: 'غير محدد';
                $newLabel = $newCommissionStartDate ?: 'غير محدد';
                AdminNotificationDispatcher::dispatch(
                    'user_commission_start_date_updated',
                    "تعديل تاريخ بدء احتساب العمولة: {$user->name}",
                    "قام {$actorName} بتعديل تاريخ بدء احتساب العمولة للمستخدم ({$user->name}) من [{$oldLabel}] إلى [{$newLabel}].",
                    url('admin/users/' . $user->id . '/wallet'),
                    'ti ti-calendar-dollar',
                    [
                        'user_id'   => $user->id,
                        'old_date'  => $oldCommissionStartDate,
                        'new_date'  => $newCommissionStartDate,
                        'actor_id'  => Auth::id(),
                    ]
                );
            }

            foreach ($filesToDelete as $file) {
                FileHelper::deleteFileIfExists($file);
            }

            return response()->json(['status' => 1, 'success' => __('User saved successfully')]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    public function destroy(Request $req)
    {
        if ((int) $req->id === 1) {
            return response()->json(['status' => 2, 'error' => 'لا يمكن حذف المستخدم الرئيسي (Owner).']);
        }

        DB::beginTransaction();

        try {
            $find = User::findOrFail($req->id);

            if ($find->teams()->count() !== 0) {
                DB::rollBack();
                return response()->json(['status' => 2, 'error' => __('The selected User has teams to mange. you can not delete hem right now')]);
            }

            if ($find->userWallet()->exists()) {
                DB::rollBack();
                return response()->json([
                    'status' => 2,
                    'error'  => 'لا يمكن حذف هذا المستخدم لأنه مرتبط بمحفظة عمولات. يمكنك تعطيل حسابه بدلاً من الحذف.',
                ]);
            }

            if ($find->investorWallet()->exists()) {
                DB::rollBack();
                return response()->json([
                    'status' => 2,
                    'error'  => 'لا يمكن حذف هذا المستخدم لأنه مرتبط بمحفظة استثمارية. يمكنك تعطيل حسابه بدلاً من الحذف.',
                ]);
            }

            $done = $find->delete();
            if (!$done) {
                DB::rollBack();
                return response()->json(['status' => 2, 'error' => __('Error to delete User')]);
            }

            \Illuminate\Support\Facades\Log::warning('Admin soft-deleted user', [
                'actor_id'   => Auth::id(),
                'deleted_id' => $find->id,
                'name'       => $find->name,
                'email'      => $find->email,
                'ip'         => $req->ip(),
            ]);

            DB::commit();
            return response()->json(['status' => 1, 'success' => __('User deleted')]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    public function updateWalletDebtCeiling(Request $req, $id): JsonResponse
    {
        $validator = Validator::make($req->all(), [
            'debt_ceiling' => 'required|numeric|min:0|max:10000000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'error'  => $validator->errors()->first('debt_ceiling'),
            ], 422);
        }

        $user = User::findOrFail($id);
        $wallet = $user->userWallet;

        if (!$wallet) {
            return response()->json([
                'status' => 2,
                'error'  => 'هذا المستخدم لا يملك محفظة بعد.',
            ], 422);
        }

        $oldCeiling = (float) $wallet->debt_ceiling;
        $newCeiling = round((float) $req->input('debt_ceiling'), 2);

        $wallet->update(['debt_ceiling' => $newCeiling]);

        return response()->json([
            'status'       => 1,
            'success'      => 'تم تحديث سقف دين المحفظة بنجاح.',
            'old_ceiling'  => $oldCeiling,
            'debt_ceiling' => $newCeiling,
        ]);
    }

    public function profile()
    {
        $user = User::find(Auth::user()->id);
        return view('admin.profile.index', compact('user'));
    }

    public function updateProfile(Request $req)
    {

        $validator = Validator::make($req->all(), [
          'name'         => 'required|string',
          'email'        => 'required|email|unique:users,email,' . Auth::id(),
          'phone'        => 'required|unique:users,phone,' . Auth::id(),
          'phone_code'   => 'required|string',
          'password'     => 'nullable|same:confirm-password',
        ], [
          'name.required'        => __('The name field is required.'),
          'email.required'       => __('The email field is required.'),
          'email.unique'         => __('The email has already been taken.'),
          'phone.required'       => __('The phone field is required.'),
          'phone.unique'         => __('The phone has already been taken.'),
          'phone_code.required'  => __('The phone code is required.'),
          'phone_code.string'    => __('The phone code must be a string.'),
          'password.same'        => __('The password and confirmation must match.'),
        ]);



        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()]);
        }
        try {
            $find = User::findOrFail(Auth::user()->id);
            $password =  $find->password;
            if ($req->filled('password')) {
                $password = Hash::make($req->password);
            }

            $done = $find->update([
              'name' => $req->name,
              'email' => $req->email,
              'password' => $password,
              'phone' => $req->phone,
              'phone_code' => $req->phone_code,
            ]);

            if (!$done) {
                DB::rollBack();
                return response()->json(['status' => 2, 'error' => __('Error to Update Profile')]);
            }
            return response()->json(['status' => 1, 'success' => __('Profile Updated Successfully')]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }
}
