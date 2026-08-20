@extends('layouts.admin')

@section('style')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.2/main.min.css" rel="stylesheet">
<style>
  .background-success {
    background: green;
    color: white !important;
  }

  .background-warning {
    background: orange;
    color: black !important;
  }

  .background-other-confirmed {
    background: magenta;
    color: white !important;
  }

  .background-other-pending {
    background: cyan;
    color: black !important;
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

  .fc-selected-date .fc-daygrid-day-number {
    color: white !important;
    /* Change the date number to white */
  }

  #calendar {
    max-width: 100%;
    margin: 20px auto;
  }

  .fc {
    font-size: 1.5rem;
  }

  @media (max-width: 768px) {
    .content-wrapper {
      min-height: 100vh !important;
    }

    #calendar {
      min-height: calc(100vh - 170px);
      margin: 10px 0;
    }

    #calendar .fc-view-harness {
      min-height: calc(100vh - 280px);
    }

    .fc .fc-toolbar {
      flex-direction: row;
      align-items: center;
      justify-content: space-between;
      gap: 4px;
    }

    .fc-toolbar-chunk {
      margin-bottom: 0;
    }

    .fc .fc-toolbar-title {
      font-size: 18px;
      white-space: nowrap;
    }

    .fc .fc-button {
      padding: 5px 8px;
      font-size: 12px;
    }
  }

  .fc-event {
    max-width: 100%;
    overflow: hidden;
    cursor: pointer !important;
    transition: transform 0.1s ease, box-shadow 0.1s ease;
  }

  .fc-event-main {
    width: 100%;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    box-sizing: border-box;
  }

  .fc-event:hover {
    transform: scale(1.02);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
  }
</style>
@endsection

@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      Dashboard
      <small>Control panel</small>
    </h1>
    <ol class="breadcrumb">
      <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="active">Dashboard</li>
    </ol>
  </section>

  <div id="calendar"></div>

  <div class="modal fade" id="eventModal" tabindex="-1" role="dialog" aria-labelledby="eventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <div class="row" style="display:flex;">
            <div class="col-md-6">
              <h3 class="modal-title text-bold" id="eventModalLabel">Function Date Booking</h3>
            </div>
            <div class="col-md-6">
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
          </div>
        </div>
        <div class="modal-body">
          <form id="eventForm">
            <meta name="_token" content="{{ csrf_token() }}">
            <input type="hidden" id="eventId">

            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="c_name" class="form-label">Client Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="c_name" id="c_name" list="clientNameSuggestions" autocomplete="off">
                  <datalist id="clientNameSuggestions">
                    @foreach($events->pluck('extendedProps.c_name')->filter()->unique()->sort() as $clientName)
                    <option value="{{ $clientName }}"></option>
                    @endforeach
                  </datalist>
                  <span class="invalid-feedback">Client name is required.</span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="date" id="date" readonly>
                  <input type="hidden" id="dateValue">
                  <span class="invalid-feedback">Date is required.</span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="c_mobile" class="form-label">Client mobile No: </label>
                  <input type="tel" class="form-control" name="c_mobile" id="c_mobile" list="clientMobileSuggestions" autocomplete="off" inputmode="numeric">
                  <datalist id="clientMobileSuggestions">
                    @foreach($events->pluck('extendedProps.c_mobile')->filter()->unique()->sort() as $clientMobile)
                    <option value="{{ $clientMobile }}"></option>
                    @endforeach
                  </datalist>
                  <span id="invalid_mobile" class="invalid-feedback">Mobile number is required.</span>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="time" class="form-label">Time</label>
                  <input type="text" class="form-control" name="time" id="time">
                  <span class=""></span>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label for="c_address" class="form-label">Client Address</label>
                  <textarea class="form-control" name="c_address" id="c_address" rows="2"></textarea>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="person" class="form-label">Persons</label>
                  <input type="text" class="form-control" name="person" id="person">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="note" class="form-label">Note</label>
                  <textarea class="form-control" name="note" id="note" rows="2"></textarea>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="form-label">Order Type</label>
                  <div>
                    <label class="radio-inline"><input type="radio" name="order_type" value="personal" checked> Personal Order</label>
                    <label class="radio-inline"><input type="radio" name="order_type" value="other"> Go with Other</label>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="status" class="form-label">Status</label>
                  <select name="status" id="status" class="form-control" style="width:100%">
                    @foreach($status as $statu)
                    <option value="{{$statu}}">{{$statu}}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="payment_status" class="form-label">Payment Status</label>
                  <select name="payment_status" id="payment_status" class="form-control" style="width:100%">
                    @foreach($paymentStatus as $paymentSta)
                    <option value="{{$paymentSta}}">{{$paymentSta}}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="total" class="form-label">Total</label>
                  <input type="text" class="form-control" name="total" id="total">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="advance" class="form-label">Advance</label>
                  <input type="text" class="form-control" name="advance" id="advance">
                </div>
              </div>
            </div>

            <div class="row" style="margin-left:5px;margin-top:15px;">
              <div class="col-12 mt-3">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="updateEvent" class="btn btn-primary">Save</button>
                <button type="button" id="deleteEvent" class="btn btn-danger"
                  style="display: none;">Delete</button>
              </div>
            </div>

          </form>
        </div>

      </div>
    </div>
  </div>

</div>

@endsection

@section('script')

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.2/main.min.js"></script>

<script>
  var userRole = "Admin";

  function formatDateForDisplay(date) {
    const parts = date.split('-');
    return `${parts[2]}-${parts[1]}-${parts[0]}`;
  }

  function resetValidation() {
    $('#eventForm .form-control').removeClass('is-invalid');
  }

  $(document).ready(function() {
    var calendar = new FullCalendar.Calendar($('#calendar')[0], {
      initialView: 'dayGridMonth',
      initialDate: @json($initialDate),
      events: @json($events),
      dateClick: function(info) {
        const today = new Date().toISOString().split('T')[0];
        const selectedDate = info.dateStr;

        // Check if the date has any event
        const eventsOnDate = calendar.getEvents().filter(function(event) {
          return FullCalendar.formatDate(event.start, {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
          }) === FullCalendar.formatDate(info.date, {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
          });
        });

        resetValidation();

        $('#deleteEvent').hide();
        $('#eventModal').modal('show');
        $('#eventForm')[0].reset();
        $('#eventId').val('');
        $('#date').val(formatDateForDisplay(selectedDate));
        $('#dateValue').val(selectedDate);
        $('#c_name').val(info.event.extendedProps.c_name);
        $('#c_mobile').val(info.event.extendedProps.c_mobile);
        $('#c_address').val(info.event.extendedProps.c_address);
        $('#time').val(info.event.extendedProps.time);
        $('#status').val(info.event.extendedProps.status);
      },
      eventContent: function(info) {
        // Use the agent's username as the title of the event
        var agentName = info.event.extendedProps.c_name || 'Unknown Agent';
        var booked = info.event.extendedProps.status;
        var orderType = info.event.extendedProps.order_type || 'personal';
        var bgColorClass = orderType === 'other' ?
          (booked === 'Confirmed' ? 'background-other-confirmed' : 'background-other-pending') :
          (booked === 'Confirmed' ? 'background-success' : 'background-warning');
        return {
          html: `<div class="fc-event-main ${bgColorClass} p-2 rounded" title="${agentName}">${agentName}</div>`
        };
      },
      dayCellDidMount: function(info) {
        var eventsOnDate = calendar.getEvents().filter(function(event) {
          return FullCalendar.formatDate(event.start, {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
          }) === FullCalendar.formatDate(info.date, {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
          });
        });
      },
      eventClick: function(info) {
        resetValidation();

        const today = new Date().toISOString().split('T')[0];
        const eventDate = info.event.startStr.split('T')[0];

        $('#eventModal').modal('show');
        $('#eventId').val(info.event.id);
        $('#date').val(formatDateForDisplay(eventDate));
        $('#dateValue').val(eventDate);
        $('#c_name').val(info.event.extendedProps.c_name); // Set client name
        $('#c_mobile').val(info.event.extendedProps.c_mobile); // Set client mobile number
        $('#c_address').val(info.event.extendedProps.c_address); // Set client mobile number
        $('#status').val(info.event.extendedProps.status); // Set event status
        $('input[name="order_type"][value="' + (info.event.extendedProps.order_type || 'personal') + '"]').prop('checked', true);
        $('#time').val(info.event.extendedProps.time); // Set event time
        $('#person').val(info.event.extendedProps.person); // Set event person
        $('#note').val(info.event.extendedProps.note); // Set event note
        $('#payment_status').val(info.event.extendedProps.payment_status); // Set event payment_status
        $('#total').val(info.event.extendedProps.total); // Set event total
        $('#advance').val(info.event.extendedProps.advance); // Set event advance
        $('#deleteEvent').show();
      },
    });
    calendar.render();

    $('#eventModal').on('hidden.bs.modal', function() {
      $('#eventForm')[0].reset();
      resetValidation(); // also clear when modal closes
    });

    $('#eventForm').submit(function(e) {
      e.preventDefault();

      let hasError = false;

      // Reset previous validation states
      $('#eventForm .form-control').on('input change', function() {
        if ($(this).val().trim() !== '') {
          $(this).removeClass('is-invalid');
        }
      });

      const requiredFields = ['#c_name', '#date'];
      requiredFields.forEach(function(field) {
        const input = $(field);
        if (!input.val().trim()) {
          input.addClass('is-invalid');
          hasError = true;
        }
      });

      // Optional mobile validation
      const mobile = $('#c_mobile').val().trim();
      // if (!mobile) {
      //   $('#c_mobile').addClass('is-invalid');
      //   $('#invalid_mobile').text('Mobile number is required.');
      //   hasError = true;
      // } else 
      if (mobile && mobile.length !== 10) {
        $('#c_mobile').addClass('is-invalid');
        $('#invalid_mobile').text('Enter 10 digits only.');
        hasError = true;
      }
      // else {
      //   $('#c_mobile').removeClass('is-invalid');
      //   $('#invalid_mobile').text('');
      // }

      if (hasError) {
        return;
      }

      var id = $('#eventId').val();
      var data = {
        _token: $('meta[name="_token"]').attr('content'),
        date: $('#dateValue').val(),
        c_name: $('#c_name').val(),
        time: $('#time').val(),
        c_mobile: $('#c_mobile').val(),
        c_address: $('#c_address').val(),
        status: $('#status').val(),
        order_type: $('input[name="order_type"]:checked').val(),
        person: $('#person').val(),
        note: $('#note').val(),
        payment_status: $('#payment_status').val(),
        total: $('#total').val(),
        advance: $('#advance').val(),
      };

      var url = id ? `/admin/event/update/${id}` : '/admin/event/store';
      var method = id ? 'PUT' : 'POST';
      var ajaxData = Object.assign({}, data, {
        _method: method
      });

      $.ajax({
        url: url,
        type: 'POST',
        data: ajaxData,
        success: function(response) {
          calendar.refetchEvents();
          $('#eventModal').modal('hide');
          const savedDate = response.date || (response.event && response.event.date);
          const month = savedDate.substring(0, 7);
          window.location.href = `{{ route('admin.dashboard') }}?month=${encodeURIComponent(month)}`;
        },
        error: function(xhr) {
          alert(xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : 'An error occurred.');
        },
      });
    });

    $('#deleteEvent').click(function() {
      var id = $('#eventId').val();

      if (!id) return;

      if (confirm('Are you sure you want to delete this event?')) {
        $.ajax({
          url: `/admin/event/delete/${id}`,
          method: 'POST',
          data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            _method: 'DELETE'
          },
          success: function(response) {
            calendar.refetchEvents();
            $('#eventModal').modal('hide');
            alert('Event deleted successfully.');
            location.reload();
          },
          error: function(xhr) {
            alert(xhr.responseJSON.error ||
              'An error occurred while deleting the event.');
          },
        });
      }
    });
  });
</script>

@endsection