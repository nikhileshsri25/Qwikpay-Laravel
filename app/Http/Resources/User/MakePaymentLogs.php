<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class MakePaymentLogs extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $statusInfo = [
            "success" =>      1,
            "pending" =>      2,
            "rejected" =>     3,
        ];
        if($this->attribute == payment_gateway_const()::SEND){
            return[
                'id' => @$this->id,
                'type' =>$this->attribute,
                'trx' => @$this->trx_id,
                'transaction_type' => __('Received Funds'),
                'transaction_heading' => "To " . @$this->details->receiver->business_name." (".@$this->details->receiver->uid.")",
                'transaction_sub_heading' => $this->details->receiver->uid,
                'request_amount' => getAmount(@$this->request_amount,2).' '.get_default_currency_code() ,
                'total_charge' => getAmount(@$this->charge->total_charge,2).' '.get_default_currency_code(),
                'reward_point' => get_amount(@$this->charge->reward_point,''),
                'payable' => getAmount(@$this->payable,2).' '.get_default_currency_code(),
                'recipient_received' => getAmount(@$this->details->recipient_amount,2).' '.get_default_currency_code(),
                'current_balance' => getAmount(@$this->available_balance,2).' '.get_default_currency_code(),
                'status' => @$this->stringStatus->value ,
                'date_time' => @$this->created_at ,
                'status_info' =>(object)@$statusInfo ,
            ];
        }elseif($this->attribute == payment_gateway_const()::RECEIVED){
            return[
                'id' => @$this->id,
                'type' =>$this->attribute,
                'trx' => @$this->trx_id,
                'transaction_type' =>  __('Received Funds'),
                'transaction_heading' => "From " .@$this->details->sender->fullname." (".@$this->details->sender->uid.")",
                'transaction_sub_heading' => $this->details->sender->uid,
                'recipient_received' => getAmount(@$this->request_amount,2).' '.get_default_currency_code(),
                'current_balance' => getAmount(@$this->available_balance,2).' '.get_default_currency_code(),
                'status' => @$this->stringStatus->value ,
                'date_time' => @$this->created_at ,
                'status_info' =>(object)@$statusInfo ,
            ];

        }
    }
}
