<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\OrderService;
use App\Http\Requests\OrderCustomerRequest;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }


    /**
     * ----------------------------------------------------------------
     * 注文作成画面（個人 / 法人 共通入口）
     * ----------------------------------------------------------------
     */
    public function create(Request $request)
    {
        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('top')->with('warning', 'カートが空です。');
        }

        $user = Auth::user();
        $deliveryTimes = \App\Models\DeliveryTime::pluck('time');

        // 🚩 法人ユーザーの場合：専用画面
        if ($user && $user->user_type === 'corporate') {

            $data = $this->orderService->buildCorporateOrderScreen($user);

            return view('order.corporate_confirm', [
                'user'              => $user,
                'corporateCustomer' => $data['corporateCustomer'],
                'deliveryAddresses' => $data['deliveryAddresses'],
                'selectedAddress'   => $data['defaultAddress'],
                'cart'              => $data['cartData']['items'],
                'subtotal'          => $data['cartData']['subtotal'],
                'shipping_fee'      => $data['cartData']['shipping_fee'],
                'total'             => $data['cartData']['total'],
                'deliveryTimes'     => $deliveryTimes,
            ]);
        }

        // 🚩 個人ユーザー
        $cartData = $this->orderService->buildPersonalOrderScreen($user);

        return view('order.create', [
            'items'        => $cartData['items'],
            'subtotal'     => $cartData['subtotal'],
            'shipping_fee' => $cartData['shipping_fee'],
            'total'        => $cartData['total'],
            'deliveryTimes' => $deliveryTimes,
        ]);
    }


    /**
     * ----------------------------------------------------------------
     * 注文内容確認（個人向け）
     * ----------------------------------------------------------------
     */
    public function confirm(OrderCustomerRequest $request)
    {
        $validated = $request->validated();

        // 配送料再計算（サービス経由）
        $cart = $this->orderService->getCartForConfirm($validated['delivery_add01']);

        session(['address' => $validated]);

        return view('order.confirm', [
            'validatedData' => $validated,
            'getCartItems'  => $cart,
        ]);
    }



    /**
     * ----------------------------------------------------------------
     * 注文完了画面
     * ----------------------------------------------------------------
     */
    public function complete()
    {
        return view('order.complete');
    }


    /**
     * ----------------------------------------------------------------
     * 住所変更画面（個人向け）
     * ----------------------------------------------------------------
     */
    public function modify($type)
    {
        $user = Auth::user();

        return view('order.modify_address', [
            'type' => $type,
            'user' => $user,
        ]);
    }
}
