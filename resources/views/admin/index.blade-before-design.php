@extends('layouts.admin')

@section('style')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.2/main.min.css" rel="stylesheet">
<style>
  /* .background-success {
    background: green;
    color:black;
  } */
  .background-warning {
    background: green;
    color: white !important;
  }

  .fc-selected-date .fc-daygrid-day-number {
    color: white !important;
    /* Change the date number to white */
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
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="eventModalLabel">Farm Book</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form id="eventForm">
            <meta name="_token" content="{{ csrf_token() }}">
            <input type="hidden" id="eventId">
            <div class="mb-3">
              <label for="c_name" class="form-label">Client Name</label>
              <input type="text" class="form-control" name="c_name" id="c_name">
            </div>
            <div class="mb-3">
              <label for="date" class="form-label">Date</label>
              <input type="text" class="form-control" name="date" id="date" readonly>
            </div>
            <div class="mb-3">
              <label for="time" class="form-label">Time</label>
              <input type="text" class="form-control" name="time" id="time">
            </div>
            <div class="mb-3">
              <label for="c_mobile" class="form-label">Client No</label>
              <input type="number" class="form-control" name="c_mobile" id="c_mobile" oninput="validateMobile(this)">
              <small id="c_mobile_error" class="text-danger" style="display: none;">
                Please enter a valid 10-digit mobile number.
              </small>
            </div>
            <div class="mb-3">
              <label for="c_address" class="form-label">Client Address</label>
              <input type="text" class="form-control" name="c_address" id="c_address">
            </div>
            <div class="mb-3">
              <label for="person" class="form-label">Persons</label>
              <input type="text" class="form-control" name="person" id="person">
            </div>
            <div class="mb-3">
              <label for="note" class="form-label">Note</label>
              <input type="text" class="form-control" name="note" id="note">
            </div>
            <div class="mb-3" id="statusList">
              <label for="status" class="form-label">Status</label>
              <select name="status" id="status" class="form-control" style="width:100%">
                @foreach($status as $statu)
                <option value="{{$statu}}">{{$statu}}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label for="payment_status" class="form-label">Payment Status</label>
              <select name="payment_status" id="payment_status" class="form-control" style="width:100%">
                @foreach($pendingStatus as $pendingSta)
                <option value="{{$pendingSta}}">{{$pendingSta}}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label for="total" class="form-label">Total</label>
              <input type="text" class="form-control" name="total" id="total">
            </div>
            <div class="mb-3">
              <label for="advance" class="form-label">Advance</label>
              <input type="text" class="form-control" name="advance" id="advance">
            </div>
            <button type="submit" id="updateEvent" class="btn btn-primary">Save</button>
            <button type="button" id="deleteEvent" class="btn btn-danger"
              style="display: none;">Delete</button>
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

  $(document).ready(function() {
    var calendar = new FullCalendar.Calendar($('#calendar')[0], {
      initialView: 'dayGridMonth',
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

        // Check if any event on that date is 'Booked'
        const isBooked = eventsOnDate.some(event => event.extendedProps.status === 'Booked');

        if (isBooked) {
          alert('This date is already booked!');
          return; // Prevent further execution
        }

        if (userRole !== 'Admin' && selectedDate < today) {
          alert('Access Denied: Agents cannot add events for past dates.');
          return; // Prevent further execution
        }

        $('#eventModal').modal('show');
        $('#eventForm')[0].reset();
        $('#eventId').val('');
        $('#date').val(selectedDate);
        $('#c_name').val(info.event.extendedProps.c_name);
        $('#c_mobile').val(info.event.extendedProps.c_mobile);
        $('#status').val(info.event.extendedProps.status);
        // $('#farms_id').val(info.event.extendedProps.farm);
        // $('#users_id').val(info.event.extendedProps.user);
        $('#deleteEvent').hide();
      },
      eventContent: function(info) {
        // Use the agent's username as the title of the event
        var agentName = info.event.extendedProps.agent_name || 'Unknown Agent';
        var booked = info.event.extendedProps.status;
        var bgColorClass = (booked === 'Booked') ? 'background-warning' : 'background-warning';
        return {
          html: `<div class="fc-event-main ${bgColorClass} p-2 rounded">${agentName}</div>`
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

        if (eventsOnDate.length > 0) {
          const eventStatus = eventsOnDate[0].extendedProps.status; // Assuming one event per day
          if (eventStatus === 'Booked') {
            info.el.style.backgroundColor = 'red'; // Background color for Booked
            info.el.style.color = 'white';
          } else if (eventStatus === 'Blocked') {
            info.el.style.backgroundColor = 'orange'; // Background color for Blocked
            info.el.style.color = 'white';
          }
          $(info.el).addClass('fc-selected-date');
        }
      },
      eventClick: function(info) {
        const today = new Date().toISOString().split('T')[0];
        const eventDate = info.event.startStr.split('T')[0];

        if (userRole !== 'Admin' && eventDate < today) {
          alert('Access Denied: Agents cannot edit past events.');
          return;
          //   $('#updateEvent').hide();
          //   $('#deleteEvent').hide();
        }

        var loginUserId = <?= auth()->user()->id ?>;
        var eventUserId = info.event.extendedProps.user;
        if (eventUserId != loginUserId && userRole !== 'Admin') {
          alert('Access Denied: You cannot edit this events.');
          return;
        }

        $('#eventModal').modal('show');
        $('#eventId').val(info.event.id);
        $('#date').val(eventDate);
        $('#c_name').val(info.event.extendedProps.c_name); // Set client name
        $('#c_mobile').val(info.event.extendedProps.c_mobile); // Set client mobile number
        $('#status').val(info.event.extendedProps.status); // Set event status
        // $('#farms_id').val(info.event.extendedProps.farm);
        // $('#users_id').val(info.event.extendedProps.user);
        if (userRole === 'Admin' && info.event.extendedProps.status == 'Booked') {
          $('#deleteEvent').show();
        }
        if (info.event.extendedProps.status != 'Booked') {
          $('#deleteEvent').show();
        }
      },
    });
    calendar.render();

    $('#eventForm').submit(function(e) {
      e.preventDefault();

      const today = new Date().toISOString().split('T')[0];
      const selectedDate = $('#date').val();

      if (userRole !== 'Admin' && selectedDate < today) {
        alert('Access Denied: Agents cannot save events for past dates.');
        return;
      }

      var id = $('#eventId').val();
      var data = {
        _token: $('meta[name="_token"]').attr('content'),
        date: $('#date').val(),
        users_id: $('#users_id').val(), // Send the agent selected
        farms_id: $('#farms_id').val(), // Send the selected farm
        c_name: $('#c_name').val(), // Send client name
        c_mobile: $('#c_mobile').val(), // Send client mobile number
        status: $('#status').val() // Send status
      };

      var url = id ? `/admin/event/update/${id}` : '/admin/event/store';
      var method = id ? 'PUT' : 'POST';

      $.ajax({
        url: url,
        method: method,
        data: data,
        success: function(response) {
          calendar.refetchEvents();
          $('#eventModal').modal('hide');
          location.reload();
        },
        error: function(xhr) {
          alert(xhr.responseJSON.error || 'An error occurred.');
        },
      });
    });

    $('#deleteEvent').click(function() {
      var id = $('#eventId').val();

      var eventDate = $('#eventDate').val();
      const today = new Date().toISOString().split('T')[0];

      if (userRole !== 'Admin' && eventDate < today) {
        alert('Access Denied: Agents cannot delete events from past dates.');
        return; // Restrict deletion
      }

      if (!id) return;

      if (confirm('Are you sure you want to delete this event?')) {
        $.ajax({
          url: `/admin/event/delete/${id}`,
          method: 'DELETE',
          data: {
            _token: $('meta[name="_token"]').attr('content')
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

  function validateMobile(input) {
    // Remove all non-digit characters
    input.value = input.value.replace(/\D/g, '');

    // Trim the input to 10 digits
    if (input.value.length > 10) {
      input.value = input.value.slice(0, 10);
    }

    // Show or hide error message based on validity
    const errorElement = document.getElementById('c_mobile_error');
    if (input.value.length === 10) {
      errorElement.style.display = 'none';
      input.setCustomValidity(''); // Clear any custom error
    } else {
      errorElement.style.display = 'block';
      input.setCustomValidity('Invalid mobile number'); // Set custom error
    }
  }
</script>

@endsection