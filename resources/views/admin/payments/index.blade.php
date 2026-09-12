@extends('layouts.admin')

@section('style')
<style>
  .payment-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 0 0 15px;
  }

  .payment-summary .label {
    font-size: 12px;
    padding: 7px 10px;
  }

  .payment-filter {
    display: flex;
    gap: 10px;
    align-items: flex-end;
    margin-bottom: 15px;
  }

  .payment-filter .form-group {
    flex: 1;
    margin: 0;
  }

  .payment-filter .form-control {
    width: 100%;
  }

  .payment-pagination {
    display: flex;
    justify-content: flex-end;
    margin-top: 15px;
  }

  .payment-pagination .pagination {
    margin: 0;
  }

  @media (max-width: 600px) {
    .payment-filter {
      flex-wrap: wrap;
    }

    .payment-filter .form-group {
      flex-basis: 100%;
    }

    .payment-filter .btn {
      flex: 1;
    }

    .payment-pagination {
      justify-content: center;
      overflow-x: auto;
    }
  }
</style>
@endsection

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>Payment Management</h1>
    <ol class="breadcrumb">
      <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="active">Payments</li>
    </ol>
  </section>

  <section class="content">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="box">
      <div class="box-header with-border">
        <h3 class="box-title">Orders and balances</h3>
      </div>
      <div class="box-body">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="payment-filter">
          <div class="form-group">
            <label for="search">Client or mobile</label>
            <input type="search" name="search" id="search" class="form-control" list="paymentClientSuggestions" value="{{ request('search') }}" placeholder="Search client or mobile" autocomplete="off">
            <datalist id="paymentClientSuggestions">
              @foreach($clientNames as $clientName)
              <option value="{{ $clientName }}"></option>
              @endforeach
              @foreach($clientMobiles as $clientMobile)
              <option value="{{ $clientMobile }}"></option>
              @endforeach
            </datalist>
          </div>
          <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
          <a href="{{ route('admin.payments.index') }}" class="btn btn-default">Reset</a>
        </form>

        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead class="bg-primary">
              <tr>
                <th>Action</th>
                <!-- <th>Order</th> -->
                <th>Function date</th>
                <th>Client</th>
                <th class="text-right">Order total</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Outstanding</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($events as $event)
              @php
              $total = (float) ($event->total ?? 0);
              $paid = (float) $event->payments->sum('amount');
              $balance = max(0, $total - $paid);
              $status = $paid <= 0 ? 'Pending' : ($balance <=0.009 ? 'Fully Paid' : 'Partially Paid' );
                $statusClass=$status==='Fully Paid' ? 'label-success' : ($status==='Partially Paid' ? 'label-warning' : 'label-default' );
                @endphp
                <tr>
                <td><a href="{{ route('admin.payments.show', $event) }}" class="btn btn-primary btn-sm"><i class="fa fa-list"></i> History</a>
                </td>
                <!-- <td>#{{ $event->id }}</td> -->
                <td>{{ $event->date ? \Carbon\Carbon::parse($event->date)->format('d-m-Y') : '-' }}</td>
                <td><strong>{{ $event->c_name }}</strong><br><small>{{ $event->c_mobile }}</small></td>
                <td class="text-right">{{ number_format($total, 2) }}</td>
                <td class="text-right">{{ number_format($paid, 2) }}</td>
                <td class="text-right">{{ number_format($balance, 2) }}</td>
                <td><span class="label {{ $statusClass }}">{{ $status }}</span></td>
                </tr>
                @empty
                <tr>
                  <td colspan="8" class="text-center text-muted">No orders found.</td>
                </tr>
                @endforelse
            </tbody>
          </table>
        </div>
        @if($events->hasPages())
        <div class="payment-pagination">{{ $events->links() }}</div>
        @endif
      </div>
    </div>
  </section>
</div>
@endsection