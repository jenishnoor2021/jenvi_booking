@extends('layouts.admin')

@section('style')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.2/main.min.css" rel="stylesheet">
<style>
  .background-success {
    background: green;
    color: white !important;
  }

  .background-warning {
    background: #899499;
    color: white !important;
  }

  .background-other-confirmed {
    background: #367fa9;
    color: white !important;
  }

  .background-other-pending {
    background: #d2d6de;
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

  .is-invalid ~ .invalid-feedback {
    visibility: visible !important;
    /* Show message without affecting layout */
  }

  .form-control.is-invalid {
    border-color: #dd4b39;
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

  .booking-modal-tabs {
    margin-bottom: 15px;
    border-bottom: 2px solid #e1e7eb;
  }

  .booking-modal-tabs>li>a {
    font-weight: 600;
    color: #4a5a68;
  }

  .booking-modal-tabs>li.active>a,
  .booking-modal-tabs>li.active>a:hover,
  .booking-modal-tabs>li.active>a:focus {
    color: #176b87;
    border-bottom: 2px solid #176b87;
  }

  .payment-summary-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
  }

  .payment-summary-card {
    flex: 1 1 150px;
    padding: 10px 12px;
    border-left: 4px solid #176b87;
    background: #f4f7f9;
    border-radius: 4px;
  }

  .payment-summary-card small {
    display: block;
    color: #667781;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
  }

  .payment-summary-card strong {
    display: block;
    margin-top: 3px;
    font-size: 17px;
    color: #1f2d3d;
  }

  .payment-quick-box {
    padding: 12px 14px;
    margin-bottom: 14px;
    background: #f8fafc;
    border: 1px solid #e1e7eb;
    border-radius: 6px;
  }

  .payment-quick-box h4 {
    margin: 0 0 10px;
    font-size: 15px;
    font-weight: 700;
    color: #1f2d3d;
  }

  .payment-total-row {
    display: flex;
    align-items: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 14px;
    padding: 10px 12px;
    background: #f8fafc;
    border: 1px solid #e1e7eb;
    border-radius: 6px;
  }

  .payment-total-row .form-group {
    flex: 1 1 200px;
    margin: 0;
  }

  .payment-action-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    margin-top: 10px;
  }

  .dashboard-summary-section {
    padding-top: 0;
    min-height: auto !important;
  }

  .dashboard-summary-section .small-box {
    margin-bottom: 15px;
    border-radius: 6px;
    overflow: hidden;
  }

  .dashboard-summary-section .small-box .inner {
    padding: 14px 16px;
  }

  .dashboard-summary-section .small-box h3 {
    margin: 0 0 6px;
    font-size: 28px;
  }

  .dashboard-summary-section .small-box p {
    margin: 0 0 4px;
    font-size: 14px;
    font-weight: 600;
    user-select: auto;
    white-space: normal;
  }

  .dashboard-summary-section .small-box .summary-meta {
    display: block;
    font-size: 12px;
    opacity: 0.92;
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

  <section class="content dashboard-summary-section">
    <div class="row">
      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="small-box bg-yellow">
          <div class="inner">
            <h3>{{ $dashboardSummary['due_count'] }}</h3>
            <p>Payment Baki (Today &amp; Past)</p>
            <span class="summary-meta">
              Baki: {{ number_format($dashboardSummary['due_amount'], 2) }}
              @if($dashboardSummary['total_not_set_count'] > 0)
                &bull; {{ $dashboardSummary['total_not_set_count'] }} Total Not Set
              @endif
            </span>
          </div>
          <div class="icon">
            <i class="fa fa-clock-o"></i>
          </div>
          <a href="{{ route('admin.payments.index', ['tab' => 'due']) }}" class="small-box-footer">
            View Payment Baki <i class="fa fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>

      <div class="col-md-4 col-sm-6 col-xs-12">
        <div class="small-box bg-green">
          <div class="inner">
            <h3>{{ $dashboardSummary['paid_count'] }}</h3>
            <p>Payment Done (Today &amp; Past)</p>
            <span class="summary-meta">
              Collected: {{ number_format($dashboardSummary['paid_amount'], 2) }}
            </span>
          </div>
          <div class="icon">
            <i class="fa fa-check-circle"></i>
          </div>
          <a href="{{ route('admin.payments.index', ['tab' => 'paid']) }}" class="small-box-footer">
            View Payment Done <i class="fa fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>

      <div class="col-md-4 col-sm-12 col-xs-12">
        <div class="small-box bg-aqua">
          <div class="inner">
            <h3>{{ $dashboardSummary['upcoming_count'] }}</h3>
            <p>Next Events (Upcoming)</p>
            <span class="summary-meta">
              @if($dashboardSummary['next_event_date'])
                Next: {{ $dashboardSummary['next_event_date'] }} &bull; Baki: {{ number_format($dashboardSummary['upcoming_balance'], 2) }}
              @else
                No upcoming events
              @endif
            </span>
          </div>
          <div class="icon">
            <i class="fa fa-calendar"></i>
          </div>
          <a href="{{ route('admin.payments.index', ['tab' => 'upcoming']) }}" class="small-box-footer">
            View Next Events <i class="fa fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>
    </div>
  </section>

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
          <ul class="nav nav-tabs booking-modal-tabs" role="tablist">
            <li role="presentation" class="active" id="bookingDetailsTabNav">
              <a href="#bookingDetailsTab" id="bookingDetailsTabLink" aria-controls="bookingDetailsTab" role="tab" data-toggle="tab">
                <i class="fa fa-calendar-check-o"></i> Booking Details
              </a>
            </li>
            <li role="presentation" id="bookingPaymentsTabNav" style="display: none;">
              <a href="#bookingPaymentsTab" id="bookingPaymentsTabLink" aria-controls="bookingPaymentsTab" role="tab" data-toggle="tab">
                <i class="fa fa-inr"></i> Payments <span class="label label-default" id="paymentTabBalanceBadge" style="margin-left:4px;"></span>
              </a>
            </li>
          </ul>

          <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="bookingDetailsTab">
              <div id="bookingTabAlert" class="alert alert-danger" style="display:none; margin-bottom:12px;"></div>
              <form id="eventForm" novalidate>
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
                  <label for="total" class="form-label">Order Total</label>
                  <input type="text" class="form-control" name="total" id="total">
                  <span id="invalid_total" class="invalid-feedback"></span>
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

            <div role="tabpanel" class="tab-pane" id="bookingPaymentsTab">
              <div id="paymentTabAlert" class="alert" style="display:none; margin-bottom:12px;"></div>

              <div class="payment-summary-grid">
                <div class="payment-summary-card">
                  <small>Order Total</small>
                  <strong id="pmSummaryTotal">0.00</strong>
                </div>
                <div class="payment-summary-card">
                  <small>Total Paid</small>
                  <strong id="pmSummaryPaid">0.00</strong>
                </div>
                <div class="payment-summary-card">
                  <small>Remaining</small>
                  <strong id="pmSummaryBalance">0.00</strong>
                </div>
                <div class="payment-summary-card">
                  <small>Status</small>
                  <strong id="pmSummaryStatus">Pending</strong>
                </div>
              </div>

              <div class="payment-total-row">
                <div class="form-group">
                  <label for="pmPaymentStatus">Payment Status</label>
                  <select id="pmPaymentStatus" class="form-control">
                    <option value="Pending">Pending</option>
                    <option value="Partially Paid">Partially Paid</option>
                    <option value="Fully Paid">Fully Paid</option>
                    <option value="Done">Done</option>
                  </select>
                </div>
                <button type="button" id="pmUpdateStatusBtn" class="btn btn-primary">
                  <i class="fa fa-check"></i> Update Status
                </button>
              </div>

              <div class="payment-quick-box">
                <h4>Record Payment</h4>
                <form id="pmAddPaymentForm" novalidate>
                  <div class="row">
                    <div class="col-sm-4 form-group">
                      <label for="pmAmount">Amount <span class="text-danger">*</span></label>
                      <input type="number" step="0.01" min="0.01" id="pmAmount" class="form-control" placeholder="0.00" required>
                      <span id="invalid_pm_amount" class="invalid-feedback"></span>
                    </div>
                    <div class="col-sm-4 form-group">
                      <label for="pmDate">Payment Date <span class="text-danger">*</span></label>
                      <input type="date" id="pmDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                      <span id="invalid_pm_date" class="invalid-feedback"></span>
                    </div>
                    <div class="col-sm-4 form-group">
                      <label for="pmType">Payment Type</label>
                      <select id="pmType" class="form-control">
                        <option value="advance">Advance</option>
                        <option value="remaining">Final / Remaining</option>
                      </select>
                    </div>
                    <div class="col-sm-4 form-group">
                      <label for="pmMethod">Payment Method</label>
                      <select id="pmMethod" class="form-control">
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="card">Card</option>
                        <option value="cheque">Cheque</option>
                        <option value="other">Other</option>
                      </select>
                    </div>
                    <div class="col-sm-4 form-group">
                      <label for="pmReference">Reference (optional)</label>
                      <input type="text" id="pmReference" class="form-control" placeholder="UPI ID, cheque no.">
                    </div>
                    <div class="col-sm-4 form-group">
                      <label for="pmNotes">Notes (optional)</label>
                      <input type="text" id="pmNotes" class="form-control" placeholder="Optional note">
                    </div>
                  </div>
                  <div class="payment-action-bar">
                    <button type="submit" id="pmSubmitBtn" class="btn btn-primary">
                      <i class="fa fa-plus"></i> Add Payment
                    </button>
                  </div>
                </form>
              </div>

              <div class="table-responsive">
                <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                  <thead class="bg-primary">
                    <tr>
                      <th>Date</th>
                      <th>Type</th>
                      <th>Method</th>
                      <th>Reference / Notes</th>
                      <th class="text-right">Amount</th>
                      <th class="text-center" style="width:60px;">Action</th>
                    </tr>
                  </thead>
                  <tbody id="pmHistoryBody">
                    <tr>
                      <td colspan="6" class="text-center text-muted">No payments recorded.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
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
    $('#eventForm .form-control, #bookingPaymentsTab .form-control').removeClass('is-invalid');
    $('#bookingTabAlert').hide().empty();
  }

  function setPaymentStatusSelect($select, value) {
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

        $('#bookingPaymentsTabNav').hide();
        $('#bookingDetailsTabLink').tab('show');
        $('#deleteEvent').hide();
        $('#eventModal').modal('show');
        $('#eventForm')[0].reset();
        $('#eventId').val('');
        $('#date').val(formatDateForDisplay(selectedDate));
        $('#dateValue').val(selectedDate);
        if (info.event && info.event.extendedProps) {
          $('#c_name').val(info.event.extendedProps.c_name);
          $('#c_mobile').val(info.event.extendedProps.c_mobile);
          $('#c_address').val(info.event.extendedProps.c_address);
          $('#time').val(info.event.extendedProps.time);
          $('#status').val(info.event.extendedProps.status);
        }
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
        setPaymentStatusSelect($('#pmPaymentStatus'), info.event.extendedProps.payment_status);
        $('#total').val(info.event.extendedProps.total); // Set event total
        $('#deleteEvent').show();

        $('#bookingPaymentsTabNav').show();
        $('#bookingDetailsTabLink').tab('show');
        loadEventPayments(info.event.id);
      },
    });
    calendar.render();

    var currentPaymentBalance = 0;
    var currentSavedPaymentStatus = 'Pending';

    var bookingFieldMap = {
      c_name: '#c_name',
      date: '#date',
      c_mobile: '#c_mobile',
      total: '#total',
      status: '#status'
    };

    var paymentFieldMap = {
      amount: '#pmAmount',
      payment_date: '#pmDate',
      payment_type: '#pmType',
      payment_method: '#pmMethod',
      payment_status: '#pmPaymentStatus',
      reference: '#pmReference',
      notes: '#pmNotes'
    };

    function getCsrfToken() {
      return $('meta[name="_token"]').attr('content') || $('meta[name="csrf-token"]').attr('content');
    }

    function renderAlertBox($alert, type, messages) {
      var list = Array.isArray(messages) ? messages.filter(Boolean) : [messages].filter(Boolean);
      if (list.length === 0) {
        $alert.hide().empty();
        return;
      }

      var alertClass = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
      $alert
        .removeClass('alert-success alert-danger alert-warning alert-info')
        .addClass(alertClass)
        .empty();

      if (list.length === 1) {
        $alert.text(list[0]);
      } else {
        var $ul = $('<ul style="margin:0; padding-left:18px;">');
        list.forEach(function(msg) {
          $ul.append($('<li>').text(msg));
        });
        $alert.append($ul);
      }
      $alert.show();
    }

    function showBookingAlert(type, messages) {
      renderAlertBox($('#bookingTabAlert'), type, messages);
    }

    function clearBookingAlert() {
      $('#bookingTabAlert').hide().empty();
    }

    function showPaymentAlert(type, messages) {
      renderAlertBox($('#paymentTabAlert'), type, messages);
    }

    function clearPaymentAlert() {
      $('#paymentTabAlert').hide().empty();
      $('#bookingPaymentsTab .form-control').removeClass('is-invalid');
    }

    function extractAjaxErrorDetails(xhr, fallback) {
      var messages = [];
      var fieldErrors = {};

      if (xhr.status === 0) {
        messages.push('Network error. Please check your connection and try again.');
      } else if (xhr.status === 419) {
        messages.push('Session expired. Please refresh the page and try again.');
      } else if (xhr.responseJSON) {
        if (xhr.responseJSON.errors && typeof xhr.responseJSON.errors === 'object') {
          fieldErrors = xhr.responseJSON.errors;
          Object.keys(fieldErrors).forEach(function(key) {
            var fieldMsgs = fieldErrors[key];
            if (Array.isArray(fieldMsgs)) {
              fieldMsgs.forEach(function(msg) {
                if (msg) {
                  messages.push(msg);
                }
              });
            }
          });
        }
        if (messages.length === 0 && (xhr.responseJSON.message || xhr.responseJSON.error)) {
          messages.push(xhr.responseJSON.message || xhr.responseJSON.error);
        }
      }

      if (messages.length === 0) {
        messages.push(fallback);
      }

      return {
        messages: messages,
        fieldErrors: fieldErrors
      };
    }

    function applyFieldErrors(fieldMap, fieldErrors) {
      Object.keys(fieldErrors || {}).forEach(function(key) {
        var selector = fieldMap[key];
        if (!selector) {
          return;
        }
        var $input = $(selector);
        if (!$input.length) {
          return;
        }
        $input.addClass('is-invalid');
        var msg = Array.isArray(fieldErrors[key]) ? fieldErrors[key][0] : fieldErrors[key];
        var $feedback = $input.closest('.form-group').find('.invalid-feedback');
        if ($feedback.length && msg) {
          $feedback.text(msg);
        }
      });
    }

    function formatMoney(value) {
      var num = parseFloat(value || 0);
      return isNaN(num) ? '0.00' : num.toFixed(2);
    }

    function formatPaymentMethod(method) {
      var labels = {
        cash: 'Cash',
        upi: 'UPI',
        bank_transfer: 'Bank Transfer',
        card: 'Card',
        cheque: 'Cheque',
        other: 'Other'
      };
      return labels[method] || method || '-';
    }

    function applyPaymentPayload(payload, flashMessage) {
      if (!payload || !payload.summary || !payload.event) {
        return;
      }

      var summary = payload.summary;
      var eventData = payload.event;
      currentPaymentBalance = parseFloat(summary.balance || 0);

      $('#pmSummaryTotal').text(formatMoney(summary.total));
      $('#pmSummaryPaid').text(formatMoney(summary.paid));
      $('#pmSummaryBalance').text(formatMoney(summary.balance));
      $('#pmSummaryStatus').text(summary.status || 'Pending');

      var $badge = $('#paymentTabBalanceBadge');
      $badge.removeClass('label-default label-warning label-success');
      if (currentPaymentBalance <= 0.009 && parseFloat(summary.paid || 0) > 0) {
        $badge.addClass('label-success').text('Paid');
      } else if (currentPaymentBalance > 0) {
        $badge.addClass('label-warning').text('Due ' + formatMoney(currentPaymentBalance));
      } else {
        $badge.addClass('label-default').text(summary.status || 'Pending');
      }

      if (currentPaymentBalance > 0.009) {
        $('#pmAmount').attr('max', formatMoney(currentPaymentBalance));
      } else {
        $('#pmAmount').removeAttr('max');
      }

      $('#pmType').val(parseFloat(summary.paid || 0) > 0 ? 'remaining' : 'advance');

      var $tbody = $('#pmHistoryBody').empty();
      var payments = payload.payments || [];
      if (payments.length === 0) {
        $tbody.append(
          $('<tr>').append(
            $('<td colspan="6" class="text-center text-muted">').text('No payments recorded.')
          )
        );
      } else {
        payments.forEach(function(payment) {
          var refNote = [payment.reference, payment.notes].filter(Boolean).join(' - ') || '-';
          var $tr = $('<tr>');
          $tr.append($('<td>').text(payment.payment_date_display || payment.payment_date || ''));
          $tr.append($('<td>').text(payment.payment_type === 'advance' ? 'Advance' : 'Final / Remaining'));
          $tr.append($('<td>').text(formatPaymentMethod(payment.payment_method)));
          $tr.append($('<td>').text(refNote));
          $tr.append($('<td class="text-right">').text(formatMoney(payment.amount)));
          $tr.append(
            $('<td class="text-center">').append(
              $('<button type="button" class="btn btn-xs btn-danger pm-delete-btn" title="Delete payment">')
                .attr('data-payment-id', payment.id)
                .append('<i class="fa fa-trash"></i>')
            )
          );
          $tbody.append($tr);
        });
      }

      // Sync Booking Details tab and calendar event state
      currentSavedPaymentStatus = eventData.payment_status || 'Pending';
      $('#total').val(eventData.total);
      setPaymentStatusSelect($('#pmPaymentStatus'), currentSavedPaymentStatus);

      var calEvent = calendar.getEventById(String(eventData.id)) || calendar.getEventById(eventData.id);
      if (calEvent) {
        calEvent.setExtendedProp('total', eventData.total);
        calEvent.setExtendedProp('advance', eventData.advance);
        calEvent.setExtendedProp('payment_status', eventData.payment_status);
      }

      if (flashMessage) {
        showPaymentAlert('success', flashMessage);
      }
    }

    function loadEventPayments(eventId) {
      clearPaymentAlert();
      $('#pmHistoryBody').html('<tr><td colspan="6" class="text-center text-muted">Loading...</td></tr>');
      $.ajax({
        url: `/admin/payments/${eventId}`,
        type: 'GET',
        headers: {
          'Accept': 'application/json'
        },
        success: function(response) {
          applyPaymentPayload(response);
        },
        error: function(xhr) {
          var details = extractAjaxErrorDetails(xhr, 'Failed to load payment details.');
          showPaymentAlert('error', details.messages);
        }
      });
    }

    function submitQuickPayment(amount) {
      var eventId = $('#eventId').val();
      if (!eventId) {
        return;
      }
      clearPaymentAlert();

      $.ajax({
        url: `/admin/payments/${eventId}`,
        type: 'POST',
        headers: {
          'Accept': 'application/json'
        },
        data: {
          _token: getCsrfToken(),
          amount: amount,
          payment_date: $('#pmDate').val(),
          payment_type: $('#pmType').val(),
          payment_method: $('#pmMethod').val(),
          reference: $('#pmReference').val(),
          notes: $('#pmNotes').val()
        },
        success: function(response) {
          $('#pmAmount').val('');
          $('#pmReference').val('');
          $('#pmNotes').val('');
          applyPaymentPayload(response.data, response.message || 'Payment recorded successfully.');
        },
        error: function(xhr) {
          var details = extractAjaxErrorDetails(xhr, 'Failed to record payment.');
          applyFieldErrors(paymentFieldMap, details.fieldErrors);
          showPaymentAlert('error', details.messages);
        }
      });
    }

    $('#pmUpdateStatusBtn').on('click', function() {
      var eventId = $('#eventId').val();
      if (!eventId) {
        return;
      }
      clearPaymentAlert();

      $.ajax({
        url: `/admin/payments/${eventId}/status`,
        type: 'POST',
        headers: {
          'Accept': 'application/json'
        },
        data: {
          _token: getCsrfToken(),
          _method: 'PUT',
          payment_status: $('#pmPaymentStatus').val()
        },
        success: function(response) {
          applyPaymentPayload(response.data, response.message || 'Payment status updated successfully.');
        },
        error: function(xhr) {
          setPaymentStatusSelect($('#pmPaymentStatus'), currentSavedPaymentStatus);
          var details = extractAjaxErrorDetails(xhr, 'Cannot update payment status while payment is remaining.');
          applyFieldErrors(paymentFieldMap, details.fieldErrors);
          showPaymentAlert('warning', details.messages);
        }
      });
    });

    $('#pmAddPaymentForm').on('submit', function(e) {
      e.preventDefault();
      clearPaymentAlert();

      var errors = [];
      var fieldErrors = {};
      var rawAmount = ($('#pmAmount').val() || '').trim();
      var parsedAmount = parseFloat(rawAmount);
      var paymentDate = ($('#pmDate').val() || '').trim();

      if (!rawAmount || isNaN(parsedAmount) || parsedAmount <= 0) {
        fieldErrors.amount = 'Enter a valid payment amount greater than 0.';
        errors.push(fieldErrors.amount);
      }

      if (!paymentDate) {
        fieldErrors.payment_date = 'Payment date is required.';
        errors.push(fieldErrors.payment_date);
      }

      if (errors.length > 0) {
        applyFieldErrors(paymentFieldMap, fieldErrors);
        showPaymentAlert('error', errors);
        return;
      }

      submitQuickPayment(rawAmount);
    });

    $('#bookingPaymentsTab').on('input change', '.form-control', function() {
      $(this).removeClass('is-invalid');
    });

    $(document).on('click', '.pm-delete-btn', function() {
      var eventId = $('#eventId').val();
      var paymentId = $(this).attr('data-payment-id');
      if (!eventId || !paymentId) {
        return;
      }
      if (!confirm('Remove this payment entry?')) {
        return;
      }
      clearPaymentAlert();

      $.ajax({
        url: `/admin/payments/${eventId}/${paymentId}`,
        type: 'POST',
        headers: {
          'Accept': 'application/json'
        },
        data: {
          _token: getCsrfToken(),
          _method: 'DELETE'
        },
        success: function(response) {
          applyPaymentPayload(response.data, response.message || 'Payment removed successfully.');
        },
        error: function(xhr) {
          var details = extractAjaxErrorDetails(xhr, 'Failed to remove payment.');
          showPaymentAlert('error', details.messages);
        }
      });
    });

    $('#eventModal').on('hidden.bs.modal', function() {
      $('#eventForm')[0].reset();
      $('#pmAddPaymentForm')[0].reset();
      $('#pmDate').val('{{ date('Y-m-d') }}');
      $('#pmPaymentStatus option[data-dynamic="true"]').remove();
      $('#bookingPaymentsTabNav').hide();
      $('#bookingDetailsTabLink').tab('show');
      clearPaymentAlert();
      clearBookingAlert();
      currentPaymentBalance = 0;
      currentSavedPaymentStatus = 'Pending';
      resetValidation(); // also clear when modal closes
    });

    $('#eventForm').on('input change', '.form-control', function() {
      if ($(this).val().trim() !== '') {
        $(this).removeClass('is-invalid');
      }
    });

    $('#eventForm').submit(function(e) {
      e.preventDefault();
      clearBookingAlert();
      $('#eventForm .form-control').removeClass('is-invalid');

      var clientErrors = [];
      var clientFieldErrors = {};

      if (!$('#c_name').val().trim()) {
        clientFieldErrors.c_name = 'Client name is required.';
        clientErrors.push(clientFieldErrors.c_name);
      }

      if (!$('#date').val().trim() || !$('#dateValue').val().trim()) {
        clientFieldErrors.date = 'Date is required.';
        clientErrors.push(clientFieldErrors.date);
      }

      const mobile = $('#c_mobile').val().trim();
      if (mobile && !/^\d{10}$/.test(mobile)) {
        clientFieldErrors.c_mobile = 'Mobile number must be 10 digits.';
        clientErrors.push(clientFieldErrors.c_mobile);
      }

      const rawTotal = $('#total').val().trim();
      if (rawTotal !== '' && (isNaN(Number(rawTotal)) || Number(rawTotal) < 0)) {
        clientFieldErrors.total = 'Order total must be a valid non-negative number.';
        clientErrors.push(clientFieldErrors.total);
      }

      if (clientErrors.length > 0) {
        applyFieldErrors(bookingFieldMap, clientFieldErrors);
        showBookingAlert('error', clientErrors);
        return;
      }

      var id = $('#eventId').val();
      var data = {
        _token: getCsrfToken(),
        date: $('#dateValue').val(),
        c_name: $('#c_name').val(),
        time: $('#time').val(),
        c_mobile: $('#c_mobile').val(),
        c_address: $('#c_address').val(),
        status: $('#status').val(),
        order_type: $('input[name="order_type"]:checked').val(),
        person: $('#person').val(),
        note: $('#note').val(),
        total: $('#total').val(),
      };

      var url = id ? `/admin/event/update/${id}` : '/admin/event/store';
      var method = id ? 'PUT' : 'POST';
      var ajaxData = Object.assign({}, data, {
        _method: method
      });

      $.ajax({
        url: url,
        type: 'POST',
        headers: {
          'Accept': 'application/json'
        },
        data: ajaxData,
        success: function(response) {
          calendar.refetchEvents();
          $('#eventModal').modal('hide');
          const savedDate = response.date || (response.event && response.event.date);
          const month = savedDate.substring(0, 7);
          window.location.href = `{{ route('admin.dashboard') }}?month=${encodeURIComponent(month)}`;
        },
        error: function(xhr) {
          var details = extractAjaxErrorDetails(xhr, 'Failed to save booking. Please check your inputs and try again.');
          applyFieldErrors(bookingFieldMap, details.fieldErrors);
          showBookingAlert('error', details.messages);
        },
      });
    });

    $('#deleteEvent').click(function() {
      var id = $('#eventId').val();

      if (!id) return;

      if (confirm('Are you sure you want to delete this event?')) {
        clearBookingAlert();
        $.ajax({
          url: `/admin/event/delete/${id}`,
          method: 'POST',
          headers: {
            'Accept': 'application/json'
          },
          data: {
            _token: getCsrfToken(),
            _method: 'DELETE'
          },
          success: function(response) {
            calendar.refetchEvents();
            $('#eventModal').modal('hide');
            alert('Event deleted successfully.');
            location.reload();
          },
          error: function(xhr) {
            var details = extractAjaxErrorDetails(xhr, 'An error occurred while deleting the event.');
            showBookingAlert('error', details.messages);
          },
        });
      }
    });
  });
</script>

@endsection