@extends('layouts.admin')

@section('style')
<link rel="stylesheet"
  href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css" />
<style>
  .datepicker-dropdown {
    z-index: 1060 !important;
    min-width: 218px;
  }
</style>
@endsection

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>{{ $expence->exists ? 'Edit Expense' : 'Add Expense' }}</h1>
  </section>
  <section class="content">
    <div class="box">
      <div class="box-body">
        @if ($errors->any())<div class="alert alert-danger">
          <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>@endif
        <form action="{{ $expence->exists ? route('admin.expences.update', $expence) . '?' . http_build_query(request()->only(['search', 'from_date', 'to_date'])) : route('admin.expences.store') }}" method="POST" enctype="multipart/form-data">
          @csrf @if ($expence->exists) @method('PUT') @endif
          <div class="form-group"><label for="title">Title</label><input type="text" name="title" id="title" class="form-control" value="{{ old('title', $expence->title) }}"></div>
          <div class="form-group"><label for="description">Description</label><textarea name="description" id="description" class="form-control" rows="4">{{ old('description', $expence->description) }}</textarea></div>
          <div class="row">
            <div class="col-md-4">
              <div class="form-group"><label for="amount">Amount</label><input type="text" name="amount" id="amount" class="form-control" value="{{ old('amount', $expence->amount) }}"></div>
            </div>
            <div class="col-md-4">
              <div class="form-group"><label for="date">Date</label><input type="text" name="date" id="date" class="form-control" value="{{ old('date', $expence->date) }}" placeholder="yyyy-mm-dd" autocomplete="off"></div>
            </div>
            <div class="col-md-4">
              <div class="form-group"><label for="status">Status</label><input type="text" name="status" id="status" class="form-control" value="{{ old('status', $expence->status) }}"></div>
            </div>
          </div>
          <div class="form-group"><label for="images">Images</label><input type="file" name="images[]" id="images" class="form-control" multiple accept="image/*">
            <p class="help-block">Optional. You can select multiple images.</p>
          </div>
          <a href="{{ route('admin.expences.index') }}" class="btn btn-default">Cancel</a> <button type="submit" class="btn btn-primary">Save Expense</button>
        </form>
        @if ($expence->exists && $expence->images->isNotEmpty())
        <hr>
        <h4>Uploaded Images</h4>
        <div class="row">
          @foreach ($expence->images as $image)
          <div class="col-xs-6 col-sm-3" style="margin-bottom:15px">
            @php
            $imagePath = ltrim($image->image, '/');
            $imagePath = preg_replace('/^public\//', '', $imagePath);
            @endphp
            <img src="{{ Storage::disk('public')->url($imagePath) }}" alt="Expense image" class="img-responsive img-thumbnail">
            <form action="{{ route('admin.expences.images.destroy', $image) }}" method="POST" onsubmit="return confirm('Delete this image?');" style="margin-top:5px">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i> Delete</button>
            </form>
          </div>
          @endforeach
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
    $('#date').datepicker({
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