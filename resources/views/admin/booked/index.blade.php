@extends('layouts.admin')
@section('style')
<link rel="stylesheet"
   href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css" />
<style>
   .form-check-input {
      width: 2em;
      height: 1em;
      background-color: #e4e4e4;
      border-radius: 1em;
      position: relative;
      appearance: none;
      outline: none;
      cursor: pointer;
      transition: background-color 0.3s ease-in-out;
   }

   .form-check-input:checked {
      background-color: #4caf50;
   }

   .form-check-input::before {
      content: '';
      position: absolute;
      top: 2px;
      left: 2px;
      width: 0.8em;
      height: 0.8em;
      background-color: white;
      border-radius: 50%;
      transition: transform 0.3s ease-in-out;
   }

   .form-check-input:checked::before {
      transform: translateX(1em);
   }

   .fade {
      opacity: 1;
   }

   /* .modal-dialog {
      margin-top: 180px;
   } */

   .modal-body {
      overflow-y: auto;
   }

   .form-group {
      margin-bottom: 0px;
      margin-top: 5px;
   }

   .invalid-feedback {
      color: red;
      font-size: 0.9rem;
      min-height: 18px;
      /* Reserve space */
      visibility: hidden;
      /* Keep space reserved */
   }

   .is-invalid+.invalid-feedback {
      visibility: visible !important;
      /* Show message without affecting layout */
   }

   .booking-filter {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 10px;
   }

   .booking-filter .form-group {
      margin: 0;
   }

   .booking-filter .date-range {
      display: flex;
      flex: 1 1 420px;
      gap: 10px;
   }

   .booking-filter .date-field {
      flex: 1 1 0;
      min-width: 0;
   }

   .booking-filter .date-field .form-control {
      width: 100%;
   }

   .booking-filter .search-field {
      flex: 1 1 220px;
   }

   .booking-filter .search-field .form-control {
      width: 100%;
   }

   .datepicker-dropdown {
      z-index: 1060 !important;
      min-width: 218px;
   }

   .booking-pagination {
      display: flex;
      justify-content: flex-end;
      margin-top: 15px;
   }

   .booking-pagination .pagination {
      display: inline-flex;
      padding-left: 0;
      margin: 0;
   }

   .booking-pagination .pagination>li>a,
   .booking-pagination .pagination>li>span {
      min-width: 36px;
      padding: 6px 10px;
      text-align: center;
   }

   .booking-pagination .pagination>li+li>a,
   .booking-pagination .pagination>li+li>span {
      margin-left: -1px;
   }

   @media (max-width: 480px) {
      .booking-pagination {
         justify-content: center;
         overflow-x: auto;
      }
   }

   @media (max-width: 480px) {
      .booking-filter {
         align-items: stretch;
      }

      .booking-filter .date-range {
         flex-basis: 100%;
         gap: 8px;
      }

      .booking-filter .date-field label {
         display: block;
         margin-bottom: 4px;
      }

      .booking-filter .date-field .form-control {
         margin-left: 0;
      }

      .booking-filter .search-field {
         flex-basis: 100%;
      }

      .booking-filter .btn {
         flex: 1 1 0;
      }
   }
</style>
@endsection
@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
   <!-- Content Header (Page header) -->
   <section class="content-header">
      <h1>
         Booked List
      </h1>
      <ol class="breadcrumb">
         <li><a href="/admin/dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
         <li class="active">Booked List</li>
      </ol>
   </section>
   <!-- Main content -->
   <section class="content">
      <div class="row">
         <div class="col-xs-12">
            <div class="box">
               <div class="box-header">
                  @if (session('success'))
                  <div class="alert text-white pl-3 pt-2 pb-2" style="background-color:green">
                     {{ session('success') }}
                  </div>
                  @endif
               </div>
               <div class="row">
                  <div class="col-md-9">

                     <div class="box-header with-border mb-3">
                        <form method="GET" action="{{ route('admin.booked.index') }}" id="filterForm" class="booking-filter">
                           <div class="date-range">
                              <div class="form-group date-field">
                                 <label for="from_date">From:</label>
                                 <input type="text" name="from_date" id="from_date" class="form-control ml-2"
                                    value="{{ old('from_date', request('from_date')) }}" placeholder="start date" autocomplete="off">
                              </div>

                              <div class="form-group date-field">
                                 <label for="to_date">To:</label>
                                 <input type="text" name="to_date" id="to_date" class="form-control ml-2"
                                    value="{{ old('to_date', request('to_date')) }}" placeholder="end date" autocomplete="off">
                              </div>
                           </div>

                           <div class="form-group search-field">
                              <input type="text" name="search" id="search" class="form-control"
                                 placeholder="Search name or mobile" value="{{ request('search') }}">
                           </div>

                           <button type="submit" class="btn btn-primary">Filter</button>
                           <a href="{{ route('admin.booked.index') }}" class="btn btn-secondary">Reset</a>
                        </form>
                     </div>

                  </div>
                  <div class="col-md-3">
                  </div>
               </div>
               <!-- /.box-header -->
               <div class="box-body" style="overflow-x:auto;margin-top:15px">
                  @if(count($events)>0)
                  <table class="table table-bordered table-striped">
                     <thead class="bg-primary">
                        <tr>
                           <th>Action</th>
                           <th>Date</th>
                           <th>Time</th>
                           <th>Client name</th>
                           <th>Client Mobile</th>
                           <!-- <th>Send Message</th> -->
                           <th>Status</th>
                        </tr>
                     </thead>
                     <tbody>
                        @foreach($events as $event)
                        <tr>

                           <td>
                              <a href="javascript:void(0);"
                                 class="btn-edit"
                                 data-id="{{ $event->id }}"
                                 style="color:white;font-size:15px;background-color:#0275d8;padding:8px;border-radius:200px;">
                                 <i class="fa fa-edit"></i>
                              </a>
                              <a href="{{route('admin.event.destroy', $event)}}" onclick="return confirm('Sure ! You want to delete this ?');"><i class="fa fa-trash" style="color:white;font-size:15px;background-color:red;padding:8px;border-radius:200px;"></i></a>
                           </td>
                           <td>{{ isset($event->date) ? \Carbon\Carbon::parse($event->date)->format('d-m-Y') : '' }}</td>
                           <td>{{$event->time}}</td>
                           <td>{{$event->c_name}}</td>
                           <td>{{$event->c_mobile}}</td>
                           <!-- <td>
                              <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#whatsappModal{{ $event->id }}">
                                 Send Message
                              </button>
                           </td> -->
                           <td>
                              <div class="form-check form-switch">
                                 <input
                                    class="form-check-input toggle-status-switch"
                                    type="checkbox"
                                    id="toggleSwitch{{ $event->id }}"
                                    data-id="{{ $event->id }}"
                                    data-status="{{ $event->status }}"
                                    {{ $event->status == 'Confirmed' ? 'checked' : '' }}>
                                 <label class="form-check-label" for="toggleSwitch{{ $event->id }}">
                                    {{ $event->status == 'Confirmed' ? 'Confirmed' : 'Pending' }}
                                 </label>
                              </div>
                           </td>
                        </tr>

                        <!-- Modal -->
                        <div class="modal fade" id="whatsappModal{{ $event->id }}" tabindex="-1" role="dialog" aria-labelledby="whatsappModalLabel{{ $event->id }}" aria-hidden="true">
                           <div class="modal-dialog" role="document">
                              <div class="modal-content">
                                 <div class="modal-header">
                                    <h5 class="modal-title" id="whatsappModalLabel{{ $event->id }}">Send WhatsApp Message</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                       <span aria-hidden="true">&times;</span>
                                    </button>
                                 </div>
                                 <div class="modal-body">
                                    <!-- Amount Field -->
                                    <div class="form-group">
                                       <label for="amount{{ $event->id }}">Amount:</label>
                                       <input type="number" class="form-control" id="amount{{ $event->id }}" placeholder="Enter Amount">
                                    </div>
                                    <!-- Message Field -->
                                    <div class="form-group">
                                       <label for="message{{ $event->id }}">Message:</label>
                                       <textarea class="form-control" id="message{{ $event->id }}" rows="3" placeholder="Enter Message"></textarea>
                                    </div>
                                 </div>
                                 <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-primary" onclick="sendWhatsAppMessage('{{ $event->id }}', '{{ $event->c_mobile }}')">Apply</button>
                                 </div>
                              </div>
                           </div>
                        </div>

                        @endforeach
                     </tbody>
                  </table>
                  @if($events->hasPages())
                  <div class="booking-pagination">
                     {{ $events->links() }}
                  </div>
                  @endif
                  @else
                  <p class="text-danger">No record Found</p>
                  @endif

               </div>
               <!-- /.box-body -->
            </div>
            <!-- /.box -->
         </div>
         <!-- /.col -->
      </div>
      <!-- /.row -->

      <div class="modal fade" id="editEventModal" tabindex="-1" role="dialog" aria-labelledby="editEventModalLabel" aria-hidden="true">
         <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
               <div class="modal-header">
                  <div class="row" style="display:flex;">
                     <div class="col-md-6">
                        <h3 class="modal-title text-bold" id="editEventModalLabel">Edit Booking</h3>
                     </div>
                     <div class="col-md-6">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                           <span aria-hidden="true">&times;</span>
                        </button>
                     </div>
                  </div>
               </div>
               <div class="modal-body">
                  <form id="editEventForm">
                     <meta name="_token" content="{{ csrf_token() }}">
                     <input type="hidden" id="edit_id">

                     <div class="row g-3">
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="c_name" class="form-label">Client Name <span class="text-danger">*</span></label>
                              <input type="text" class="form-control" name="c_name" id="edit_c_name">
                              <span class="invalid-feedback">Client name is required.</span>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                              <input type="text" class="form-control" name="date" id="edit_date" readonly>
                              <span class="invalid-feedback">Date is required.</span>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="c_mobile" class="form-label">Client mobile No:</label>
                              <input type="number" class="form-control" name="c_mobile" id="edit_c_mobile">
                              <span id="invalid_mobile" class="invalid-feedback">Mobile number is required.</span>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="time" class="form-label">Time</label>
                              <input type="text" class="form-control" name="time" id="edit_time">
                              <span class=""></span>
                           </div>
                        </div>
                        <div class="col-md-12">
                           <div class="form-group">
                              <label for="c_address" class="form-label">Client Address</label>
                              <textarea class="form-control" name="c_address" id="edit_c_address" rows="2"></textarea>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="person" class="form-label">Persons</label>
                              <input type="text" class="form-control" name="person" id="edit_person">
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="note" class="form-label">Note</label>
                              <textarea class="form-control" name="note" id="edit_note" rows="2"></textarea>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label class="form-label">Order Type</label>
                              <div>
                                 <label class="radio-inline"><input type="radio" name="edit_order_type" value="personal" checked> Personal Order</label>
                                 <label class="radio-inline"><input type="radio" name="edit_order_type" value="other"> Go with Other</label>
                              </div>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="status" class="form-label">Status</label>
                              <select name="status" id="edit_status" class="form-control" style="width:100%">
                                 <option value="Confirmed">Confirmed</option>
                                 <option value="Pending">Pending</option>
                              </select>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="payment_status" class="form-label">Payment Status</label>
                              <select name="payment_status" id="edit_payment_status" class="form-control" style="width:100%">
                                 <option value="Pending">Pending</option>
                                 <option value="Done">Done</option>
                              </select>
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="total" class="form-label">Total</label>
                              <input type="text" class="form-control" name="total" id="edit_total">
                           </div>
                        </div>
                        <div class="col-md-6">
                           <div class="form-group">
                              <label for="advance" class="form-label">Advance</label>
                              <input type="text" class="form-control" name="advance" id="edit_advance">
                           </div>
                        </div>
                     </div>

                     <div class="row" style="margin-left:5px;margin-top:15px;">
                        <div class="col-12 mt-3">
                           <button type="button" class="btn btn-primary" id="updateEventBtn">Update</button>
                           <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        </div>
                     </div>

                  </form>
               </div>

            </div>
         </div>
      </div>

   </section>
   <!-- /.content -->
</div>

@endsection

@section('script')
<script>
   $(document).on('change', '.toggle-status-switch', function() {
      const toggleSwitch = $(this);
      const eventId = toggleSwitch.data('id');
      const currentStatus = toggleSwitch.data('status');
      const newStatus = currentStatus == 'Confirmed' ? 'Pending' : 'Confirmed'; // Toggle status

      $.ajax({
         url: "{{ route('admin.booked.event') }}",
         type: "POST",
         data: {
            _token: "{{ csrf_token() }}",
            id: eventId,
            status: newStatus, // Send the new status to the backend
         },
         success: function(response) {
            if (response.success) {
               // Update the label text to reflect the new status
               toggleSwitch.next('label').text(response.status);
               toggleSwitch.data('status', newStatus); // Update the data-status attribute
               alert('Status updated successfully');
            } else {
               alert(response.message);
               // Revert the toggle in case of an error
               toggleSwitch.prop('checked', currentStatus == 'Confirmed');
            }
         },
         error: function() {
            alert('An error occurred. Please try again.');
            // Revert the toggle in case of an error
            toggleSwitch.prop('checked', currentStatus == 'Confirmed');
         }
      });
   });
</script>

<script>
   function sendWhatsAppMessage(id, mobileNumber) {
      // Get input values
      let amount = document.getElementById('amount' + id).value;
      let message = document.getElementById('message' + id).value;

      // Check if both fields are filled
      if (amount && message) {
         // Encode the message for URL
         let encodedMessage = encodeURIComponent(`Amount: ${amount}\nMessage: ${message}`);

         // Redirect to WhatsApp API URL
         let whatsappUrl = `https://api.whatsapp.com/send?phone=${mobileNumber}&text=${encodedMessage}`;
         window.open(whatsappUrl, '_blank');
      } else {
         alert('Please fill all fields!');
      }
   }
</script>

<script>
   function setEditPaymentStatusSelect($select, value) {
      $select.find('option[data-dynamic="true"]').remove();
      const resolved = value || 'Pending';
      if ($select.find('option').filter(function() { return this.value === resolved; }).length === 0) {
         $select.append($('<option>', {
            value: resolved,
            text: resolved,
            'data-dynamic': 'true'
         }));
      }
      $select.val(resolved);
   }

   // 🟢 FETCH Event Data
   $(document).on('click', '.btn-edit', function() {
      const id = $(this).data('id');

      $.ajax({
         url: '/admin/event/' + id + '/edit', // route for fetching
         type: 'GET',
         success: function(response) {
            if (response.success) {
               const e = response.event;
               $('#edit_id').val(e.id);
               $('#edit_date').val(e.date);
               $('#edit_time').val(e.time);
               $('#edit_c_name').val(e.c_name);
               $('#edit_c_mobile').val(e.c_mobile);
               $('input[name="edit_order_type"][value="' + (e.order_type || 'personal') + '"]').prop('checked', true);
               $('#edit_c_address').val(e.c_address);
               $('#edit_status').val(e.status);
               $('#edit_note').val(e.note);
               setEditPaymentStatusSelect($('#edit_payment_status'), e.payment_status);
               $('#edit_person').val(e.person);
               $('#edit_total').val(e.total);
               $('#edit_advance').val(e.advance);

               // ✅ Bootstrap 5 modal show
               $('#editEventModal').modal('show');
            } else {
               alert('Failed to fetch data');
            }
         },
         error: function() {
            alert('Something went wrong while fetching data.');
         }
      });
   });


   // 🟢 UPDATE Event Data
   $('#updateEventBtn').on('click', function(e) {
      e.preventDefault();

      let hasError = false;

      $('#editEventForm .form-control').removeClass('is-invalid');

      const requiredFields = ['#edit_c_name', '#edit_date'];
      requiredFields.forEach(function(field) {
         const input = $(field);
         if (!input.val().trim()) {
            input.addClass('is-invalid');
            hasError = true;
         }
      });

      // Optional mobile validation
      const mobile = $('#edit_c_mobile').val().trim();
      if (!mobile) {
         // $('#edit_c_mobile').addClass('is-invalid');
         // $('#invalid_mobile').text('Mobile number is required.');
         // hasError = true;
      } else if (mobile.length !== 10) {
         $('#edit_c_mobile').addClass('is-invalid');
         $('#invalid_mobile').text('Enter 10 digits only.');
         hasError = true;
      } else {
         $('#invalid_mobile').text('');
      }

      if (hasError) {
         return;
      }

      const id = $('#edit_id').val();
      const formData = {
         _token: "{{ csrf_token() }}",
         id: id,
         date: $('#edit_date').val(),
         time: $('#edit_time').val(),
         c_name: $('#edit_c_name').val(),
         c_mobile: $('#edit_c_mobile').val(),
         order_type: $('input[name="edit_order_type"]:checked').val(),
         person: $('#edit_person').val(),
         c_address: $('#edit_c_address').val(),
         note: $('#edit_note').val(),
         payment_status: $('#edit_payment_status').val(),
         total: $('#edit_total').val(),
         advance: $('#edit_advance').val(),
         status: $('#edit_status').val()
      };

      $.ajax({
         url: '/admin/event/' + id,
         type: 'POST',
         data: Object.assign({}, formData, {
            _method: 'PUT'
         }),
         success: function(response) {
            if (response.success) {
               alert('Record updated successfully!');
               $('#editEventModal').modal('hide');

               const row = $('a.btn-edit[data-id="' + id + '"]').closest('tr');
               row.find('td:nth-child(2)').text(response.event.date);
               row.find('td:nth-child(3)').text(response.event.time);
               row.find('td:nth-child(4)').text(response.event.c_name);
               row.find('td:nth-child(5)').text(response.event.c_mobile);
               row.find('td:nth-child(6) label').text(response.event.status);
            } else {
               alert(response.message);
            }
         },
         error: function(xhr) {
            alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Failed to update booking.');
         }
      });
   });
</script>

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