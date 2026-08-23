@extends('layouts.admin')

@section('style')
<link rel="stylesheet"
  href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css" />
<style>
  .datepicker-dropdown {
    z-index: 1060 !important;
    min-width: 218px;
  }

  .expense-pagination {
    display: flex;
    justify-content: flex-end;
    margin-top: 15px;
  }

  .expense-pagination .pagination {
    display: inline-flex;
    padding-left: 0;
    margin: 0;
  }

  .expense-pagination .pagination>li>a,
  .expense-pagination .pagination>li>span {
    min-width: 36px;
    padding: 6px 10px;
    text-align: center;
  }

  .expense-pagination .pagination>li+li>a,
  .expense-pagination .pagination>li+li>span {
    margin-left: -1px;
  }

  .expense-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 10px;
    margin-bottom: 15px;
  }

  .expense-add {
    margin-bottom: 15px;
  }

  .expense-filters .form-group {
    flex: 1 1 180px;
    margin: 0;
  }

  .expense-filters .form-control {
    width: 100%;
  }

  .expense-filters .filter-actions {
    display: flex;
    gap: 8px;
  }

  @media (max-width: 480px) {
    .expense-filters .form-group {
      flex-basis: 100%;
    }

    .expense-filters .filter-actions {
      width: 100%;
    }

    .expense-filters .filter-actions .btn {
      flex: 1 1 0;
    }

    .expense-pagination {
      justify-content: center;
      overflow-x: auto;
    }
  }
</style>
@endsection

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>Expenses</h1>
    <ol class="breadcrumb">
      <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="active">Expenses</li>
    </ol>
  </section>
  <section class="content">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="box">
      <div class="box-header with-border">
        <div class="expense-add">
          <a href="{{ route('admin.expences.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Add Expense</a>
        </div>
        <form method="GET" action="{{ route('admin.expences.index') }}" class="expense-filters">
          <div class="form-group">
            <label for="expense_search">Search</label>
            <input type="text" name="search" id="expense_search" class="form-control"
              value="{{ request('search') }}" placeholder="Title, description or amount">
          </div>
          <div class="form-group">
            <label for="from_date">From date</label>
            <input type="text" name="from_date" id="from_date" class="form-control"
              value="{{ request('from_date') }}" placeholder="yyyy-mm-dd" autocomplete="off">
          </div>
          <div class="form-group">
            <label for="to_date">To date</label>
            <input type="text" name="to_date" id="to_date" class="form-control"
              value="{{ request('to_date') }}" placeholder="yyyy-mm-dd" autocomplete="off">
          </div>
          <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('admin.expences.index') }}" class="btn btn-default">Reset</a>
          </div>
        </form>
      </div>
      <div class="box-body" style="overflow-x:auto">
        <table class="table table-bordered table-striped">
          <thead class="bg-primary">
            <tr>
              <th>Action</th>
              <th>Title</th>
              <th>Description</th>
              <th>Amount</th>
              <th>Date</th>
              <th>Status</th>
              <th>Images</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($expences as $expence)
            <tr>
              <td style="white-space:nowrap"><a href="{{ route('admin.expences.edit', $expence) . '?' . http_build_query(request()->only(['search', 'from_date', 'to_date'])) }}" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i></a>
                <form action="{{ route('admin.expences.destroy', $expence) }}" method="POST" style="display:inline" onsubmit="return confirm('Sure! You want to delete this expense?');">@csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button></form>
              </td>
              <td>{{ $expence->title }}</td>
              <td>{{ $expence->description }}</td>
              <td>{{ $expence->amount }}</td>
              <td>{{ $expence->date ? \Carbon\Carbon::parse($expence->date)->format('d-m-Y') : '' }}</td>
              <td>{{ $expence->status }}</td>
              <td>{{ $expence->images->count() }}</td>
            </tr>
            @empty
            <tr>
              <td colspan="7" class="text-center">No expenses found.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
        @if ($expences->hasPages())
        <div class="expense-pagination">
          {{ $expences->appends(request()->except('page'))->links() }}
        </div>
        @endif
      </div>
    </div>
  </section>
</div>
@endsection

@section('script')
<script>
  $(document).ready(function() {
    $('#from_date, #to_date').datepicker({
      format: 'yyyy-mm-dd',
      todayHighlight: true,
      autoclose: true,
      container: 'body',
      orientation: 'auto'
    }).on('focus', function() {
      $(this).datepicker('show');
    });
  });
</script>
@endsection