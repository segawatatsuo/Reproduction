<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;
use App\Models\DeliveryTime;
use App\Models\CorporateCustomer;
use App\Models\DeliveryAddress;

class OrderService
{
    protected $cartService;
    protected $shippingFeeService;

    public function __construct(CartService $cartService, ShippingFeeService $shippingFeeService)
    {
        $this->cartService = $cartService;
        $this->shippingFeeService = $shippingFeeService;
    }


    /**
     * ---------------------------------------------------
     * 法人顧客：注文作成処理（OrderController@create 用）
     * ---------------------------------------------------
     */
    public function buildCorporateOrderScreen($user)
    {
        $corporateCustomer = $user->corporateCustomer()->with('orders')->first();

        // デフォルト住所
        $defaultAddress = $this->getCorporateDefaultAddress($corporateCustomer);

        // 配送料計算に使用する都道府県
        $prefecture = $defaultAddress->add01 ?? $corporateCustomer->order_add01;

        // カート情報
        $cartData = $this->cartService->getCartItems($user, $prefecture);

        // 配送先（is_default=1）
        $deliveryAddress = $corporateCustomer->deliveryAddresses->where('is_default', 1)->first();

        // 住所まとめ
        $address = $this->buildCorporateAddressData($corporateCustomer, $deliveryAddress);

        // セッション保存
        $this->storeCorporateSession($corporateCustomer->id, $address, $cartData);

        return [
            'corporateCustomer' => $corporateCustomer,
            'defaultAddress'    => $defaultAddress,
            'deliveryAddress'   => $deliveryAddress,
            'deliveryAddresses' => $corporateCustomer->deliveryAddresses,
            'cartData'          => $cartData,
        ];
    }


    /**
     * ---------------------------------------------------
     * 個人顧客：注文作成処理（OrderController@create 用）
     * ---------------------------------------------------
     */
    public function buildPersonalOrderScreen($user)
    {
        $cartData = $this->cartService->getCartItems($user, null);

        // 配送料をセッション保存
        session(['shipping_fee' => $cartData['shipping_fee']]);

        return $cartData;
    }



    /**
     * ---------------------------------------------------
     * 法人向け：デフォルト住所取得（なければ最初の住所）
     * ---------------------------------------------------
     */
    private function getCorporateDefaultAddress($corporateCustomer)
    {
        return $corporateCustomer->defaultDeliveryAddress
            ?? $corporateCustomer->deliveryAddresses()->first();
    }



    /**
     * ---------------------------------------------------
     * 法人向け：住所データ構築
     * ---------------------------------------------------
     */
    private function buildCorporateAddressData($corporateCustomer, $deliveryAddress)
    {
        return [
            // 注文者情報
            'order_company_name' => $corporateCustomer->order_company_name ?? '',
            'order_department'   => $corporateCustomer->order_department ?? '',
            'order_sei'          => $corporateCustomer->order_sei ?? '',
            'order_mei'          => $corporateCustomer->order_mei ?? '',
            'order_email'        => $corporateCustomer->order_email ?? '',
            'order_phone'        => $corporateCustomer->order_phone ?? '',
            'order_zip'          => $corporateCustomer->order_zip ?? '',
            'order_add01'        => $corporateCustomer->order_add01,
            'order_add02'        => $corporateCustomer->order_add02,
            'order_add03'        => $corporateCustomer->order_add03,

            // お届け先情報
            'delivery_company_name' => $deliveryAddress->company_name ?? '',
            'delivery_department'   => $deliveryAddress->department ?? '',
            'delivery_sei'          => $deliveryAddress->sei ?? '',
            'delivery_mei'          => $deliveryAddress->mei ?? '',
            'delivery_email'        => $deliveryAddress->email ?? '',
            'delivery_phone'        => $deliveryAddress->phone ?? '',
            'delivery_zip'          => $deliveryAddress->zip ?? '',
            'delivery_add01'        => $deliveryAddress->add01,
            'delivery_add02'        => $deliveryAddress->add02,
            'delivery_add03'        => $deliveryAddress->add03,
        ];
    }



    /**
     * ---------------------------------------------------
     * 法人向け：セッション保存
     * ---------------------------------------------------
     */
    private function storeCorporateSession($corporateCustomerId, $address, $cartData)
    {
        session([
            'corporate_customer_id' => $corporateCustomerId,
            'address'               => $address,
            'shipping_fee'          => $cartData['shipping_fee'],
            'subtotal'              => $cartData['subtotal'],
        ]);
    }

    /*
    confirm() の計算は「サービス側の責務」にすべきなので、
    OrderService に public メソッド getCartForConfirm() を追加します。
    */

    public function getCartForConfirm($prefecture)
    {
        return $this->cartService->getCartItems(null, $prefecture);
    }

}
