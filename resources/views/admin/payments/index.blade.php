@extends('layouts.admin')

@section('style')
<style>
  .payment-tabs {
    margin-bottom: 15px;
    border-bottom: 2px solid #e1e7eb;
  }

  .payment-tabs>li>a {
    font-weight: 600;
    color: #4a5a68;
  }

  .payment-tabs>li.active>a,
  .payment-tabs>li.active>a:hover,
  .payment-tabs>li.active>a:focus {
    color: #176b87;
    border-bottom: 2px solid #176b87;
  }

  .payment-tabs .badge {
    margin-left: 4px;
    background-color: #6c7a86;
  }

  .payment-tabs>li.active .badge {
    background-color: #176b87;
  }

  .payment-summary-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 15px;
  }

  .payment-summary-box {
    flex: 1 1 160px;
    padding: 10px 14px;
    background: #f4f7f9;
    border-left: 4px solid #3c8dbc;
    border-radius: 4px;
  }

  .payment-summary-box.box-due {
    border-left-color: #dd4b39;
  }

  .payment-summary-box.box-paid {
    border-left-color: #00a65a;
  }

  .payment-summary-box small {
    display: block;
    color: #667781;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
  }

  .payment-summary-box strong {
    display: block;
    margin-top: 3px;
    font-size: 18px;
    color: #1f2d3d;
  }

  .payment-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: flex-end;
    margin-bottom: 15px;
  }

  .payment-filter .form-group {
    flex: 1 1 160px;
    margin: 0;
  }

  .payment-filter .form-group.search-group {
    flex: 2 1 220px;
  }

  .payment-filter .form-control {
    width: 100%;
  }

  .payment-filter-actions {
    display: flex;
    gap: 8px;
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
    .payment-filter .form-group,
    .payment-filter .form-group.search-group,
    .payment-filter-actions {
      flex-basis: 100%;
    }

    .payment-filter-actions .btn {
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
    <h1>Payment &amp; Order Management</h1>
    <ol class="breadcrumb">
      <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="active">Payments</li>
    </ol>
  </section>

  <section class="content">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="box">
      <div class="box-header with-border">
        <h3 class="box-title">
          @if($activeTab === 'due')
            Payment Baki (Today &amp; Past Orders)
          @elseif($activeTab === 'paid')
            Payment Done (Today &amp; Past Orders)
          @elseif($activeTab === 'upcoming')
            Next Events (Upcoming Orders)
          @else
            All Orders &amp; Balances
          @endif
        </h3>
      </div>
      <div class="box-body">
        <ul class="nav nav-tabs payment-tabs" role="tablist">
          <li role="presentation" class="{{ $activeTab === 'due' ? 'active' : '' }}">
            <a href="{{ route('admin.payments.index', array_filter(['tab' => 'due', 'search' => request('search'), 'status' => request('status'), 'order_type' => request('order_type')])) }}">
              <i class="fa fa-clock-o"></i> Payment Baki <span class="badge">{{ $tabSummary['due_count'] }}</span>
            </a>
          </li>
          <li role="presentation" class="{{ $activeTab === 'paid' ? 'active' : '' }}">
            <a href="{{ route('admin.payments.index', array_filter(['tab' => 'paid', 'search' => request('search'), 'status' => request('status'), 'order_type' => request('order_type')])) }}">
              <i class="fa fa-check-circle"></i> Payment Done <span class="badge">{{ $tabSummary['paid_count'] }}</span>
            </a>
          </li>
          <li role="presentation" class="{{ $activeTab === 'upcoming' ? 'active' : '' }}">
            <a href="{{ route('admin.payments.index', array_filter(['tab' => 'upcoming', 'search' => request('search'), 'status' => request('status'), 'order_type' => request('order_type')])) }}">
              <i class="fa fa-calendar"></i> Next Events <span class="badge">{{ $tabSummary['upcoming_count'] }}</span>
            </a>
          </li>
          <li role="presentation" class="{{ $activeTab === 'all' ? 'active' : '' }}">
            <a href="{{ route('admin.payments.index', array_filter(['tab' => 'all', 'search' => request('search'), 'status' => request('status'), 'order_type' => request('order_type')])) }}">
              <i class="fa fa-list"></i> All Orders <span class="badge">{{ $tabSummary['all_count'] }}</span>
            </a>
          </li>
        </ul>

        <div class="payment-summary-strip">
          <div class="payment-summary-box">
            <small>Orders in List</small>
            <strong>{{ $filteredSummary['count'] }}</strong>
          </div>
          <div class="payment-summary-box">
            <small>Order Total</small>
            <strong>{{ number_format($filteredSummary['total'], 2) }}</strong>
          </div>
          <div class="payment-summary-box box-paid">
            <small>Total Paid</small>
            <strong>{{ number_format($filteredSummary['paid'], 2) }}</strong>
          </div>
          <div class="payment-summary-box box-due">
            <small>Total Baki (Remaining)</small>
            <strong>{{ number_format($filteredSummary['balance'], 2) }}</strong>
          </div>
        </div>

        <form method="GET" action="{{ route('admin.payments.index') }}" class="payment-filter">
          <input type="hidden" name="tab" value="{{ $activeTab }}">
          <div class="form-group search-group">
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
          <div class="form-group">
            <label for="from_date">From date</label>
            <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
          </div>
          <div class="form-group">
            <label for="to_date">To date</label>
            <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
          </div>
          <div class="form-group">
            <label for="status">Order status</label>
            <select name="status" id="status" class="form-control">
              <option value="">All Status</option>
              <option value="Confirmed" {{ request('status') === 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
              <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
            </select>
          </div>
          <div class="form-group">
            <label for="order_type">Order type</label>
            <select name="order_type" id="order_type" class="form-control">
              <option value="">All Types</option>
              <option value="personal" {{ request('order_type') === 'personal' ? 'selected' : '' }}>Personal</option>
              <option value="other" {{ request('order_type') === 'other' ? 'selected' : '' }}>Go with Other</option>
            </select>
          </div>
          <div class="payment-filter-actions">
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
            <a href="{{ route('admin.payments.index', ['tab' => $activeTab]) }}" class="btn btn-default">Reset</a>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead class="bg-primary">
              <tr>                <th>Function date</th>
                <th>Client</th>
                <th>Order status</th>
                <th class="text-right">Order total</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Baki (Remaining)</th>
                <th>Payment status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($events as $event)
              @php
                $breakdown = $event->paymentBreakdown();
                $eventDateRaw = $event->date ? substr((string) $event->date, 0, 10) : '';
                $orderStatus = $event->status ?: 'Pending';
                $orderStatusClass = $orderStatus === 'Confirmed' ? 'label-success' : 'label-warning';
                $orderTypeLabel = ($event->order_type ?? 'personal') === 'other' ? 'Go with Other' : 'Personal';
              @endphp
              <tr>
                <td>
                  {{ $event->date ? \Carbon\Carbon::parse($event->date)->format('d-m-Y') : '-' }}
                  @if($eventDateRaw === $today)
                    <span class="label label-info">Today</span>
                  @endif
                  @if($event->time)
                    <br><small class="text-muted">{{ $event->time }}</small>
                  @endif
                </td>
                <td>
                  <strong>{{ $event->c_name }}</strong>
                  @if($event->c_mobile)
                    <br><small>{{ $event->c_mobile }}</small>
                  @endif
                  <br><small class="text-muted">{{ $orderTypeLabel }}</small>
                </td>
                <td><span class="label {{ $orderStatusClass }}">{{ $orderStatus }}</span></td>
                <td class="text-right">
                  @if($breakdown['has_total'])
                    {{ number_format($breakdown['total'], 2) }}
                  @else
                    <span class="label label-danger">Total Not Set</span>
                  @endif
                </td>
                <td class="text-right">{{ number_format($breakdown['paid'], 2) }}</td>
                <td class="text-right">
                  @if($breakdown['has_total'])
                    {{ number_format($breakdown['balance'], 2) }}
                  @else
                    <span class="text-muted">-</span>
                  @endif
                </td>
                <td><span class="label {{ $breakdown['label_class'] }}">{{ $breakdown['label'] }}</span></td>
                <td>
                  <a href="{{ route('admin.payments.show', $event) }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-list"></i> {{ $breakdown['is_paid'] ? 'History' : 'Pay / History' }}
                  </a>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="8" class="text-center text-muted">No orders found in this list.</td>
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