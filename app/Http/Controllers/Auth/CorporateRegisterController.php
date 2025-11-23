<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorporateRegistrationRequest;
use App\Http\Requests\IndividualRegistrationRequest;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\CorporateCustomer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Events\Registered;

class CorporateRegisterController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    /*「入力フォーム表示」は create()*/
    public function create()
    {
        return view('auth.corporate-register');
    }
    /**
     * 法人取引会員登録の確認ページを表示します。
     *
     * @param  \App\Http\Requests\CorporateRegistrationRequest  $request
     * @return \Illuminate\View\View
     */
    public function confirm(CorporateRegistrationRequest $request)
    {
        $input = $request->validated();
        $request->session()->put('corporate_register_data', $input);
        return view('auth.corporate-confirm', ['input' => $input]);
    }

    public function store(Request $request)
    {
        $input = $request->session()->get('corporate_register_data');

        if (!$input) {
            return redirect()->route('corporate.register');
        }

        DB::beginTransaction();

        try {
            // 1. ユーザー作成
            $user = User::create([
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
                'user_type' => 'corporate',
            ]);

            // 2. 法人基本情報作成（注文者情報のみ）
            $corporateCustomer = CorporateCustomer::create([
                'user_id' => $user->id,
                'order_company_name' => $input['order_company_name'],
                'order_department' => $input['order_department'] ?? null,
                'order_sei' => $input['order_sei'],
                'order_mei' => $input['order_mei'] ?? null,
                'order_phone' => $input['order_phone'] ?? null,
                'homepage' => $input['homepage'] ?? null,
                'email' => $input['email'],
                'order_zip' => $input['order_zip'],
                'order_add01' => $input['order_add01'] ?? null,
                'order_add02' => $input['order_add02'] ?? null,
                'order_add03' => $input['order_add03'] ?? null,
                'discount_rate' => 0,
                'is_approved' => true,
                'same_as_orderer' => $input['same_as_orderer'],

            ]);

            // 3. お届け先情報登録
            if (isset($input['same_as_orderer']) && $input['same_as_orderer'] == '1') {
                // 注文者情報をコピーしてデフォルト送付先にする
                $corporateCustomer->deliveryAddresses()->create([
                    'company_name' => $input['order_company_name'],
                    'department' => $input['order_department'] ?? null,
                    'sei' => $input['order_sei'],
                    'mei' => $input['order_mei'],
                    'phone' => $input['order_phone'],
                    'email' => $input['email'],
                    'zip' => $input['order_zip'],
                    'add01' => $input['order_add01'],
                    'add02' => $input['order_add02'],
                    'add03' => $input['order_add03'],
                    'is_default' => true,
                ]);
            } else {
                // フォームから入力された送付先を登録
                $corporateCustomer->deliveryAddresses()->create([
                    'company_name' => $input['delivery_company_name'] ?? null,
                    'department' => $input['delivery_department'] ?? null,
                    'sei' => $input['delivery_sei'] ?? null,
                    'mei' => $input['delivery_mei'] ?? null,
                    'phone' => $input['delivery_phone'] ?? null,
                    'email' => $input['delivery_email'] ?? $input['email'],
                    'zip' => $input['delivery_zip'] ?? null,
                    'add01' => $input['delivery_add01'] ?? null,
                    'add02' => $input['delivery_add02'] ?? null,
                    'add03' => $input['delivery_add03'] ?? null,
                    'is_default' => true,
                ]);
            }

            DB::commit();

            event(new Registered($user));
            $request->session()->put('resent_email', $input['email']);
            $request->session()->forget('corporate_register_data');

            return redirect()->route('corporate.register.confirm_message');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => '登録中にエラーが発生しました。']);
        }
    }


    // 既存の個人ユーザー登録用（元のコントローラーを残す場合）
    public function showIndividualForm()
    {
        return view('auth.register');
    }

    /**
     * 個人ユーザー登録の確認処理
     *
     * @param  \App\Http\Requests\IndividualRegistrationRequest
     * @return \Illuminate\View\View
     */
    public function confirmIndividual(IndividualRegistrationRequest $request)
    {
        $input = $request->validated();
        $request->session()->put('register_data', $input);
        return view('auth.confirm', ['input' => $input]);
    }

    // 個人ユーザー登録の保存処理（元のstoreメソッドをリネーム）
    public function storeIndividual(Request $request)
    {
        $input = $request->session()->get('register_data');

        if (!$input) {
            return redirect()->route('register');
        }

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'postal_code' => $input['postal_code'] ?? null,
            'address' => $input['address'] ?? null,
            'phone' => $input['phone'] ?? null,
            'user_type' => 'individual',
        ]);

        event(new Registered($user));
        $request->session()->forget('register_data');

        return redirect()->route('verification.notice')
            ->with('status', '登録が完了しました。メールを確認してアカウントを有効化してください。');
    }
}
