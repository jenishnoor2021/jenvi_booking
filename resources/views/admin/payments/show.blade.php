@extends('layouts.admin')

@section('style')
<style>
  .payment-metrics {
    display: flex;
    flex-wrap: wrap;
    margin: 0 -5px 15px;
  }

  .payment-metric {
    flex: 1 1 180px;
    margin: 5px;
    padding: 15px;
    border-left: 4px solid #3c8dbc;
    background: #f4f7f9;
  }

  .payment-metric small {
    display: block;
    color: #667781;
    text-transform: uppercase;
    font-weight: 700;
  }

  .payment-metric strong {
    display: block;
    margin-top: 5px;
    font-size: 22px;
  }

  .payment-form {
    padding: 15px;
    margin-bottom: 20px;
    background: #f4f7f9;
    border: 1px solid #e1e7eb;
  }

  .payment-form .form-group {
    margin-bottom: 10px;
  }

  .payment-form .form-control {
    width: 100%;
  }

  .payment-form .btn {
    margin-top: 25px;
  }

  .method-breakdown td {
    border-top: 0 !important;
  }

  .payment-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-width: 92px;
    white-space: nowrap;
  }

  .payment-actions form {
    display: inline-flex;
    margin: 0;
  }

  .order-total-form {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    margin: 0 100px 15px 0;
    padding: 10px 12px;
    border: 1px solid #e1e7eb;
    background: #f4f7f9;
  }

  .order-total-form .form-group {
    width: 220px;
    margin: 0;
  }

  .order-total-form .btn {
    height: 34px;
  }

  @media (max-width: 600px) {
    .order-total-form {
      align-items: stretch;
      flex-wrap: wrap;
      margin-right: 0;
    }

    .order-total-form .form-group {
      width: 100%;
    }

    .order-total-form .btn {
      width: 100%;
    }
  }

  .payment-actions .btn {
    width: 30px;
    height: 28px;
    padding: 4px 0;
    line-height: 18px;
  }

  @media (max-width: 600px) {
    .payment-form .btn {
      margin-top: 0;
      width: 100%;
    }
  }
</style>
@endsection

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>Payment History <small>Order #{{ $event->id }}</small></h1>
    <ol class="breadcrumb">
      <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
      <li><a href="{{ route('admin.payments.index') }}">Payments</a></li>
      <li class="active">Order #{{ $event->id }}</li>
    </ol>
  </section>

  <section class="content">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    @php
    $total = (float) ($event->total ?? 0);
    $paid = (float) $event->payments->sum('amount');
    $advancePaid = (float) $event->payments->where('payment_type', 'advance')->sum('amount');
    $remainingPaid = (float) $event->payments->where('payment_type', 'remaining')->sum('amount');
    $balance = max(0, $total - $paid);
    $status = $paid <= 0 ? 'Pending' : ($balance <=0.009 ? 'Fully Paid' : 'Partially Paid' );
      $methodTotals=$event->payments->groupBy('payment_method')->map(function ($payments) { return $payments->sum('amount'); });
      @endphp

      <div class="box">
        <div class="box-header with-border">
          <a href="{{ route('admin.payments.index') }}" class="btn btn-default btn-sm pull-right"><i class="fa fa-arrow-left"></i> All payments</a>
          <h3 class="box-title">{{ $event->c_name }} <small>{{ $event->c_mobile }}</small></h3>
        </div>
        <div class="box-body">
          <div class="payment-metrics">
            <div class="payment-metric"><small>Order total</small><strong>{{ number_format($total, 2) }}</strong></div>
            <div class="payment-metric"><small>Advance paid</small><strong>{{ number_format($advancePaid, 2) }}</strong></div>
            <div class="payment-metric"><small>Remaining paid</small><strong>{{ number_format($remainingPaid, 2) }}</strong></div>
            <div class="payment-metric"><small>Total paid</small><strong>{{ number_format($paid, 2) }}</strong></div>
            <div class="payment-metric"><small>Outstanding</small><strong>{{ number_format($balance, 2) }}</strong></div>
            <div class="payment-metric"><small>Status</small><strong>{{ $status }}</strong></div>
          </div>

          <form method="POST" action="{{ route('admin.payments.total.update', $event) }}" class="order-total-form">
            @csrf
            @method('PUT')
            <div class="form-group">
              <label for="order_total">Order total</label>
              <input type="number" step="0.01" min="{{ number_format($paid, 2, '.', '') }}" name="total" id="order_total" class="form-control" value="{{ old('total', number_format($total, 2, '.', '')) }}" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update total</button>
          </form>

          <div class="row">
            <div class="col-md-7">
              <div class="payment-form">
                <h4>Record a payment</h4>
                <form method="POST" action="{{ route('admin.payments.store', $event) }}">
                  @csrf
                  <div class="row">
                    <div class="col-sm-6 form-group">
                      <label for="amount">Amount</label>
                      <input type="number" step="0.01" min="0.01" max="{{ $balance }}" name="amount" id="amount" class="form-control" value="{{ old('amount') }}" required>
                    </div>
                    <div class="col-sm-6 form-group">
                      <label for="payment_date">Payment date</label>
                      <input type="date" name="payment_date" id="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-sm-6 form-group">
                      <label for="payment_type">Payment type</label>
                      <select name="payment_type" id="payment_type" class="form-control" required>
                        <option value="advance" {{ old('payment_type') === 'advance' ? 'selected' : '' }}>Advance</option>
                        <option value="remaining" {{ old('payment_type') === 'remaining' ? 'selected' : '' }}>Final / remaining</option>
                      </select>
                    </div>
                    <div class="col-sm-6 form-group">
                      <label for="payment_method">Payment method</label>
                      <select name="payment_method" id="payment_method" class="form-control" required>
                        @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'bank_transfer' => 'Bank transfer', 'card' => 'Card', 'cheque' => 'Cheque', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" {{ old('payment_method') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-sm-6 form-group">
                      <label for="reference">Reference (optional)</label>
                      <input type="text" name="reference" id="reference" class="form-control" value="{{ old('reference') }}" placeholder="UPI ID, cheque no. etc.">
                    </div>
                    <div class="col-sm-6 form-group">
                      <label for="notes">Notes (optional)</label>
                      <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes') }}">
                    </div>
                    <div class="col-sm-12"><button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Save payment</button></div>
                  </div>
                </form>
              </div>
            </div>
            <div class="col-md-5">
              <h4>Paid by method</h4>
              <table class="table table-condensed method-breakdown">
                <tbody>
                  @forelse($methodTotals as $method => $methodTotal)
                  <tr>
                    <td>{{ ucwords(str_replace('_', ' ', $method)) }}</td>
                    <td class="text-right">{{ number_format($methodTotal, 2) }}</td>
                  </tr>
                  @empty
                  <tr>
                    <td colspan="2" class="text-muted">No payments recorded.</td>
                  </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <h4>Transaction history</h4>
          <div class="table-responsive">
            <table class="table table-bordered table-striped">
              <thead class="bg-primary">
                <tr>
                  <th>Actions</th>
                  <th>Date</th>
                  <th>Type</th>
                  <th>Method</th>
                  <th>Reference / notes</th>
                  <th class="text-right">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($event->payments as $payment)
                <tr>
                  <td class="text-right payment-actions">
                    <button type="button" class="btn btn-primary btn-xs edit-payment-button"
                      title="Edit payment" aria-label="Edit payment"
                      data-toggle="modal" data-target="#editPaymentModal"
                      data-id="{{ $payment->id }}"
                      data-amount="{{ $payment->amount }}"
                      data-payment-type="{{ $payment->payment_type }}"
                      data-payment-method="{{ $payment->payment_method }}"
                      data-payment-date="{{ $payment->payment_date->format('Y-m-d') }}"
                      data-reference="{{ $payment->reference }}"
                      data-notes="{{ $payment->notes }}">
                      <i class="fa fa-edit"></i>
                    </button>
                    <form method="POST" action="{{ route('admin.payments.destroy', [$event, $payment]) }}" onsubmit="return confirm('Remove this payment?');">@csrf @method('DELETE')<button class="btn btn-danger btn-xs" type="submit" title="Delete payment" aria-label="Delete payment"><i class="fa fa-trash"></i></button></form>
                  </td>
                  <td>{{ $payment->payment_date->format('d-m-Y') }}</td>
                  <td>{{ $payment->payment_type === 'advance' ? 'Advance' : 'Final / remaining' }}</td>
                  <td>{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</td>
                  <td>{{ $payment->reference }}{{ $payment->notes ? ' - ' . $payment->notes : '' }}</td>
                  <td class="text-right">{{ number_format((float) $payment->amount, 2) }}</td>
                </tr>
                @empty
                <tr>
                  <td colspan="6" class="text-center text-muted">No payment transactions recorded.</td>
                </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
  </section>
</div>

<div class="modal fade" id="editPaymentModal" tabindex="-1" role="dialog" aria-labelledby="editPaymentModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="POST" id="editPaymentForm">
        @csrf
        @method('PUT')
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="editPaymentModalLabel">Edit payment</h4>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="edit_payment_amount">Amount</label>
            <input type="number" step="0.01" min="0.01" name="amount" id="edit_payment_amount" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="edit_payment_date">Payment date</label>
            <input type="date" name="payment_date" id="edit_payment_date" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="edit_payment_type">Payment type</label>
            <select name="payment_type" id="edit_payment_type" class="form-control" required>
              <option value="advance">Advance</option>
              <option value="remaining">Final / remaining</option>
            </select>
          </div>
          <div class="form-group">
            <label for="edit_payment_method">Payment method</label>
            <select name="payment_method" id="edit_payment_method" class="form-control" required>
              @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'bank_transfer' => 'Bank transfer', 'card' => 'Card', 'cheque' => 'Cheque', 'other' => 'Other'] as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label for="edit_payment_reference">Reference</label>
            <input type="text" name="reference" id="edit_payment_reference" class="form-control">
          </div>
          <div class="form-group">
            <label for="edit_payment_notes">Notes</label>
            <textarea name="notes" id="edit_payment_notes" class="form-control" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update payment</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  $(document).on('click', '.edit-payment-button', function() {
    const button = $(this);
    const paymentId = button.data('id');

    const updateUrl = "{{ route('admin.payments.update', [$event, '__PAYMENT__']) }}".replace('__PAYMENT__', paymentId);
    $('#editPaymentForm').attr('action', updateUrl);
    $('#edit_payment_amount').val(button.data('amount'));
    $('#edit_payment_date').val(button.data('payment-date'));
    $('#edit_payment_type').val(button.data('payment-type'));
    $('#edit_payment_method').val(button.data('payment-method'));
    $('#edit_payment_reference').val(button.data('reference') || '');
    $('#edit_payment_notes').val(button.data('notes') || '');
  });
</script>
@endsection