<div class="pos-tab-content">
    <div class="row">
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('sale_sms_template', 'Sale SMS Template') !!} <br>
                <span style="font-size: 12px">Dynamic Fields Accepted: Customer Name: [customer_name], Business Name:
                    [business_name], Business Number: [business_number], Total Amount: [total_amount], Paid: [paid_amount], Due: [due_amount], Total Due: [total_due], Invoice URL:
                    [invoice_url]</span>

                <textarea class="form-control sms-template-textarea" name="sale_sms_template" id="sale_sms_template" rows="5">{{ $sms_settings_template->sale_sms_template ?? "Dear [customer_name],
Thank you for shopping at [business_name].
Total Amount: BDT [total_amount]
Paid: BDT [paid_amount]
Due: BDT [due_amount]
Total Due: BDT [total_due]

Click to see your invoice copy: 
[invoice_url]

Best Regards,
[business_name]
[business_number]" }}</textarea>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('purchase_sms_template', 'Purchase SMS Template') !!} <br>
                <span style="font-size: 12px">Dynamic Fields Accepted: Supplier Name: [supplier_name], Business Name:
                    [business_name], Business Number: [business_number], Total Amount: [total_amount], Paid: [paid_amount], Due: [due_amount], Total Due: [total_due]</span>
                <textarea class="form-control sms-template-textarea" name="purchase_sms_template" id="purchase_sms_template"
                    rows="5">{{ $sms_settings_template->purchase_sms_template ?? "Dear [supplier_name],
Thank you for your supply to [business_name].
Total Amount: BDT [total_amount]
Paid: BDT [paid_amount]
Due: BDT [due_amount]
Total Due: BDT [total_due]


Best Regards,  
[business_name]
[business_number]" }}</textarea>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('sale_replace_sms_template', 'Sale Return SMS Template') !!} <br>
                <span style="font-size: 12px">Dynamic Fields: Customer Name: [customer_name], Business Name:
                    [business_name], Business Number: [business_number], Original Amount: [original_amount], Returned Amount: [returned_amount]</span>
                <textarea class="form-control sms-template-textarea" name="sale_replace_sms_template" id="sale_replace_sms_template"
                    rows="5">{{ $sms_settings_template->sale_replace_sms_template ?? "Dear [customer_name],  
Thank you for shopping with [business_name].
We’ve successfully processed your sale return.
Original Amount: BDT [original_amount]
Returned Amount: BDT [returned_amount]

Best regards,  
[business_name]
[business_number]" }}</textarea>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('due_receive_sms_template', 'Due Receive SMS Template') !!} <br>
                <span style="font-size: 12px">Dynamic Fields: Customer Name: [customer_name], Business Name:
                    [business_name], Paid: [paid_amount], Due: [due_amount]</span>
                <textarea class="form-control sms-template-textarea" name="due_receive_sms_template" id="due_receive_sms_template"
                    rows="5">{{ $sms_settings_template->due_receive_sms_template ?? "Dear [customer_name], 
Thank you for your payment to [business_name].
We have successfully received the due payment: BDT [paid_amount]
Now your total due amount is: BDT [due_amount]

Best Regards,
[business_name]" }}</textarea>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('due_payment_sms_template', 'Due Payment SMS Template') !!} <br> 
                <span style="font-size: 12px">Dynamic Fields: Supplier Name: [supplier_name], Business Name:
                    [business_name], Paid: [paid_amount], Due: [due_amount]</span>
                <textarea class="form-control sms-template-textarea" name="due_payment_sms_template" id="due_payment_sms_template"
                    rows="5">{{ $sms_settings_template->due_payment_sms_template ?? "Dear [supplier_name], 
We have successfully pament the due payment: BDT [paid_amount]
Now Your Total Due Amount Is: BDT [due_amount]

Best Regards,
[business_name]" }}</textarea>
            </div>
        </div>

        {{-- <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('installment_sms_template', 'Installment SMS Template') !!} <br>
                <span style="font-size: 12px">Dynamic Fields: Customer Name: [customer_name], Business Name:
                    [business_name], Total Amount: [total_amount], Paid: [paid_amount], Due: [due_amount]</span>
                <textarea class="form-control sms-template-textarea" name="installment_sms_template" id="installment_sms_template"
                    rows="5">{{ $sms_settings_template->installment_sms_template ?? "" }}</textarea>
            </div>
        </div> --}}
    </div>
</div>
