@extends('layouts.admin')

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
      <div class="box-header with-border"><a href="{{ route('admin.expences.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Add Expense</a></div>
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
              <td style="white-space:nowrap"><a href="{{ route('admin.expences.edit', $expence) }}" class="btn btn-primary btn-sm"><i class="fa fa-edit"></i></a>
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
      </div>
    </div>
  </section>
</div>
@endsection