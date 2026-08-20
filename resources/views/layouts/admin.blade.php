<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Dashboard</title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="icon" type="image/png" sizes="32x32" href="{{asset('/images/favicon.ico')}}">
  <!-- Bootstrap 3.3.7 -->
  <link rel="stylesheet" href="{{asset('bower_components/bootstrap/dist/css/bootstrap.min.css')}}">
  <!-- DataTables -->
  <link rel="stylesheet" href="{{asset('/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css')}}">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="{{asset('bower_components/font-awesome/css/font-awesome.min.css')}}">
  <!-- Ionicons -->
  <link rel="stylesheet" href="{{asset('bower_components/Ionicons/css/ionicons.min.css')}}">
  <!-- Theme style -->
  <link rel="stylesheet" href="{{asset('css/AdminLTE.css')}}">
  <!-- AdminLTE Skins. Choose a skin from the css/skins
       folder instead of downloading all of them to reduce the load. -->
  <link rel="stylesheet" href="{{asset('css/skins/_all-skins.min.css')}}">

  <!-- Google Font -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">

  <!-- trinymce  -->
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.0/jquery.min.js"></script>
  <!-- <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script> -->
  <style>
    .boldclass {
      font-weight: bold;
    }

    p {
      -webkit-user-select: all;
      /* Safari */
      -ms-user-select: all;
      user-select: all;
      margin: 0;
      white-space: pre-wrap;
    }

    .error {
      color: red;
    }

    #eventModal .modal-dialog,
    #editEventModal .modal-dialog {
      width: min(920px, calc(100% - 32px));
      margin: 24px auto;
    }

    #eventModal .modal-content,
    #editEventModal .modal-content {
      overflow: hidden;
      border: 0;
      border-radius: 14px;
      box-shadow: 0 16px 45px rgba(15, 35, 55, 0.25);
    }

    #eventModal .modal-header,
    #editEventModal .modal-header {
      padding: 18px 24px;
      color: #fff;
      border: 0;
      background: linear-gradient(135deg, #176b87, #2f9bb5);
    }

    #eventModal .modal-header .row,
    #editEventModal .modal-header .row {
      display: flex;
      align-items: center;
      width: 100%;
      margin: 0;
    }

    #eventModal .modal-header .row>.col-md-6:first-child,
    #editEventModal .modal-header .row>.col-md-6:first-child {
      flex: 1;
      width: auto;
    }

    #eventModal .modal-header .row>.col-md-6:last-child,
    #editEventModal .modal-header .row>.col-md-6:last-child {
      width: auto;
      padding: 0;
      text-align: right;
    }

    #eventModal .modal-title,
    #editEventModal .modal-title {
      margin: 0;
      font-size: 21px;
      letter-spacing: 0;
    }

    #eventModal .close,
    #editEventModal .close {
      color: #fff;
      opacity: 0.85;
      font-size: 25px;
    }

    #eventModal .modal-body,
    #editEventModal .modal-body {
      padding: 22px 24px 24px;
      overflow: visible;
      background: #f5f8fa;
    }

    #eventModal .form-group,
    #editEventModal .form-group {
      margin: 0 0 14px;
    }

    #eventModal .form-label,
    #editEventModal .form-label {
      display: block;
      margin-bottom: 6px;
      color: #304553;
      font-size: 12px;
      font-weight: 700;
    }

    #eventModal .form-control,
    #editEventModal .form-control {
      height: 40px;
      border: 1px solid #d5e0e6;
      border-radius: 7px;
      box-shadow: none;
      background: #fff;
    }

    #eventModal textarea.form-control,
    #editEventModal textarea.form-control {
      height: auto;
    }

    #eventModal .form-control:focus,
    #editEventModal .form-control:focus {
      border-color: #2f9bb5;
      box-shadow: 0 0 0 3px rgba(47, 155, 181, 0.14);
    }

    #eventModal .radio-inline,
    #editEventModal .radio-inline {
      display: inline-flex;
      align-items: center;
      width: auto;
      white-space: nowrap;
      margin: 0 8px 0 0;
      padding: 9px 12px;
      color: #425866;
      border: 1px solid #d5e0e6;
      border-radius: 7px;
      background: #fff;
      font-size: 12px;
      cursor: pointer;
    }

    #eventModal .radio-inline input,
    #editEventModal .radio-inline input {
      position: static !important;
      display: inline-block;
      flex: 0 0 auto;
      width: auto;
      height: auto;
      margin: 0 5px 0 0 !important;
      vertical-align: middle;
      accent-color: #176b87;
    }

    #eventModal .row[style],
    #editEventModal .row[style] {
      margin: 8px 0 0;
      padding-top: 16px;
      /* border-top: 1px solid #dce6eb; */
    }

    #eventModal .btn,
    #editEventModal .btn {
      min-width: 92px;
      border-radius: 7px;
      font-weight: 600;
    }

    @media (max-width: 768px) {

      #eventModal,
      #editEventModal {
        padding: 0 !important;
        overflow-y: auto;
      }

      #eventModal .modal-dialog,
      #editEventModal .modal-dialog {
        width: 100%;
        min-height: 100%;
        margin: 0;
      }

      #eventModal .modal-content,
      #editEventModal .modal-content {
        min-height: 100vh;
        border-radius: 0;
      }

      #eventModal .modal-header,
      #editEventModal .modal-header {
        padding: 15px 18px;
      }

      #eventModal .modal-body,
      #editEventModal .modal-body {
        padding: 10px 10px 12px;
      }

      #eventModal .modal-body .row,
      #editEventModal .modal-body .row {
        margin-left: -5px;
        margin-right: -5px;
      }

      #eventModal .modal-body .row.g-3,
      #editEventModal .modal-body .row.g-3 {
        display: flex;
        flex-wrap: wrap;
        row-gap: 0;
      }

      #eventModal .modal-body .col-md-6,
      #editEventModal .modal-body .col-md-6 {
        width: 50%;
        padding-left: 5px;
        padding-right: 5px;
      }

      #eventModal .modal-body .col-md-12,
      #editEventModal .modal-body .col-md-12 {
        width: 100%;
        padding-left: 5px;
        padding-right: 5px;
      }

      #eventModal .form-group,
      #editEventModal .form-group {
        margin-top: 0;
        margin-bottom: 2px;
      }

      #eventModal .form-label,
      #editEventModal .form-label {
        margin-bottom: 4px;
        font-size: 12px;
      }

      #eventModal .form-control,
      #editEventModal .form-control {
        height: 40px;
        padding: 6px 10px;
        font-size: 14px;
      }

      #eventModal textarea.form-control,
      #editEventModal textarea.form-control {
        height: 64px;
        resize: vertical;
      }

      #eventModal .radio-inline,
      #editEventModal .radio-inline {
        display: inline-flex;
        width: auto;
        max-width: 100%;
        margin: 0 3px 0 0;
        padding: 5px 6px;
        font-size: 11px;
      }

      #eventModal .row.g-3>div:nth-child(1),
      #editEventModal .row.g-3>div:nth-child(1) {
        order: 1;
        width: 100%;
      }

      #eventModal .row.g-3>div:nth-child(2),
      #editEventModal .row.g-3>div:nth-child(2) {
        order: 2;
      }

      #eventModal .row.g-3>div:nth-child(4),
      #editEventModal .row.g-3>div:nth-child(4) {
        order: 3;
      }

      #eventModal .row.g-3>div:nth-child(3),
      #editEventModal .row.g-3>div:nth-child(3) {
        order: 4;
      }

      #eventModal .row.g-3>div:nth-child(6),
      #editEventModal .row.g-3>div:nth-child(6) {
        order: 5;
      }

      #eventModal .row.g-3>div:nth-child(5),
      #editEventModal .row.g-3>div:nth-child(5) {
        order: 6;
        width: 100%;
      }

      #eventModal .row.g-3>div:nth-child(8),
      #editEventModal .row.g-3>div:nth-child(8) {
        order: 7;
      }

      #eventModal .row.g-3>div:nth-child(9),
      #editEventModal .row.g-3>div:nth-child(9) {
        order: 8;
      }

      #eventModal .row.g-3>div:nth-child(7),
      #editEventModal .row.g-3>div:nth-child(7) {
        order: 9;
        width: 100%;
      }

      #eventModal .row.g-3>div:nth-child(10),
      #editEventModal .row.g-3>div:nth-child(10) {
        order: 10;
      }

      #eventModal .row.g-3>div:nth-child(11),
      #editEventModal .row.g-3>div:nth-child(11) {
        order: 11;
      }

      #eventModal .row.g-3>div:nth-child(12),
      #editEventModal .row.g-3>div:nth-child(12) {
        order: 12;
        width: 100%;
      }

      #eventModal .row[style],
      #editEventModal .row[style] {
        padding-top: 6px;
      }

      #eventModal .row[style],
      #editEventModal .row[style] {
        margin-top: 2px;
      }
    }
  </style>

  @yield('style')

</head>

<body class="hold-transition skin-blue sidebar-mini">
  <div class="wrapper">

    <header class="main-header">
      <!-- Logo -->
      <a href="/admin" class="logo">
        <!-- mini logo for sidebar mini 50x50 pixels -->
        <span class="logo-mini"><b>J</b>V</span>
        <!-- logo for regular state and mobile devices -->
        <span class="logo-lg"><b>JENVI</b></span>
      </a>
      <!-- Header Navbar: style can be found in header.less -->
      <nav class="navbar navbar-static-top">
        <!-- Sidebar toggle button-->
        <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
          <span class="sr-only">Toggle navigation</span>
        </a>

        <div class="navbar-custom-menu">
          <ul class="nav navbar-nav">
            @if(Session::has('user'))
            <!-- User Account: style can be found in dropdown.less -->
            <li class="dropdown user user-menu">
              <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                <img src="{{asset('/images/user-icone.png')}}" class="user-image" alt="User Image">
                <span class="hidden-xs">{{Session::get('user')['name']}}</span>
              </a>

              <ul class="dropdown-menu">

                <!-- User image -->
                <li class="user-header">
                  <img src="{{asset('/images/user-icone.png')}}" class="img-circle" alt="User Image">

                  <br />
                  <span style="color:#fff">
                    {{Session::get('user')['name']}}<br />
                    {{Session::get('user')['username']}}
                  </span>
                </li>

                <!-- Menu Footer-->
                <li class="user-footer">

                  <div class="pull-right">
                    <a href="/logout" class="btn btn-default btn-flat">Sign out</a>
                  </div>
                </li>

              </ul>
            </li>
            <!-- Control Sidebar Toggle Button -->
            <!-- <li>
            <a href="#" data-toggle="control-sidebar"><i class="fa fa-gears"></i></a>
          </li> -->
            @else
            <li><a href="/">Login</a></li>
            @endif
          </ul>
        </div>
      </nav>
    </header>
    <!-- Left side column. contains the logo and sidebar -->
    <aside class="main-sidebar">
      <!-- sidebar: style can be found in sidebar.less -->
      <section class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel">
          <div class="pull-left image">
            <img src="{{asset('/images/user-icone.png')}}" class="img-circle" alt="User Image">
          </div>
          <div class="pull-left info">
            @if(Session::has('user'))
            <p>{{Session::get('user')['name']}}</p>
            @else
            <p>Alexander Pierce</p>
            @endif
            <a href="#"><i class="fa fa-circle text-success"></i> Online</a>
          </div>
        </div>
        <!-- search form -->
        <!-- <form action="#" method="get" class="sidebar-form">
        <div class="input-group">
          <input type="text" name="q" class="form-control" placeholder="Search...">
          <span class="input-group-btn">
                <button type="submit" name="search" id="search-btn" class="btn btn-flat"><i class="fa fa-search"></i>
                </button>
              </span>
        </div>
      </form> -->
        <!-- /.search form -->
        <!-- sidebar menu: : style can be found in sidebar.less -->
        <ul class="sidebar-menu" data-widget="tree">
          <li class="header">MAIN NAVIGATION</li>
          <li class="{{ (request()->segment(2) == 'dashboard') ? 'active' : '' }}"><a href="/admin/dashboard"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a></li>
          <li class="{{ (request()->segment(2) == 'booked') ? 'active' : '' }}"><a href="/admin/booked"><i class="fa fa-dashboard"></i> <span>Booked List</span></a></li>
          <li class="{{ (request()->segment(2) == 'expences') ? 'active' : '' }}"><a href="{{ route('admin.expences.index') }}"><i class="fa fa-money"></i> <span>Expenses</span></a></li>
          <!-- <li class="{{ (request()->segment(1) == 'profile') ? 'active' : '' }}"><a href="/profile/{{Session::get('user')['id']}}"><i class="fa fa-dashboard"></i><span>Change password</span></a></li> -->
          <!-- <li class="nav-item">
            <a class="nav-link" href="/profile/{{Session::get('user')['id']}}">
              <i class="fa fa-dashboard"></i>
              <span class="menu-title">Change Password</span>
            </a>
          </li> -->
        </ul>
      </section>
      <!-- /.sidebar -->
    </aside>

    @yield('content')

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
      <!-- Create the tabs -->
      <ul class="nav nav-tabs nav-justified control-sidebar-tabs">
        <li><a href="#control-sidebar-home-tab" data-toggle="tab"><i class="fa fa-home"></i></a></li>
        <li><a href="#control-sidebar-settings-tab" data-toggle="tab"><i class="fa fa-gears"></i></a></li>
      </ul>
      <!-- Tab panes -->
      <div class="tab-content">
        <!-- Home tab content -->
        <div class="tab-pane" id="control-sidebar-home-tab">
          <h3 class="control-sidebar-heading">Recent Activity</h3>
          <ul class="control-sidebar-menu">
            <li>
              <a href="javascript:void(0)">
                <i class="menu-icon fa fa-birthday-cake bg-red"></i>

                <div class="menu-info">
                  <h4 class="control-sidebar-subheading">Langdon's Birthday</h4>

                  <p>Will be 23 on April 24th</p>
                </div>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)">
                <i class="menu-icon fa fa-user bg-yellow"></i>

                <div class="menu-info">
                  <h4 class="control-sidebar-subheading">Frodo Updated His Profile</h4>

                  <p>New phone +1(800)555-1234</p>
                </div>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)">
                <i class="menu-icon fa fa-envelope-o bg-light-blue"></i>

                <div class="menu-info">
                  <h4 class="control-sidebar-subheading">Nora Joined Mailing List</h4>

                  <p>nora@example.com</p>
                </div>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)">
                <i class="menu-icon fa fa-file-code-o bg-green"></i>

                <div class="menu-info">
                  <h4 class="control-sidebar-subheading">Cron Job 254 Executed</h4>

                  <p>Execution time 5 seconds</p>
                </div>
              </a>
            </li>
          </ul>
          <!-- /.control-sidebar-menu -->

          <h3 class="control-sidebar-heading">Tasks Progress</h3>
          <ul class="control-sidebar-menu">
            <li>
              <a href="javascript:void(0)">
                <h4 class="control-sidebar-subheading">
                  Custom Template Design
                  <span class="label label-danger pull-right">70%</span>
                </h4>

                <div class="progress progress-xxs">
                  <div class="progress-bar progress-bar-danger" style="width: 70%"></div>
                </div>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)">
                <h4 class="control-sidebar-subheading">
                  Update Resume
                  <span class="label label-success pull-right">95%</span>
                </h4>

                <div class="progress progress-xxs">
                  <div class="progress-bar progress-bar-success" style="width: 95%"></div>
                </div>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)">
                <h4 class="control-sidebar-subheading">
                  Laravel Integration
                  <span class="label label-warning pull-right">50%</span>
                </h4>

                <div class="progress progress-xxs">
                  <div class="progress-bar progress-bar-warning" style="width: 50%"></div>
                </div>
              </a>
            </li>
            <li>
              <a href="javascript:void(0)">
                <h4 class="control-sidebar-subheading">
                  Back End Framework
                  <span class="label label-primary pull-right">68%</span>
                </h4>

                <div class="progress progress-xxs">
                  <div class="progress-bar progress-bar-primary" style="width: 68%"></div>
                </div>
              </a>
            </li>
          </ul>
          <!-- /.control-sidebar-menu -->

        </div>
        <!-- /.tab-pane -->
        <!-- Stats tab content -->
        <div class="tab-pane" id="control-sidebar-stats-tab">Stats Tab Content</div>
        <!-- /.tab-pane -->
        <!-- Settings tab content -->
        <div class="tab-pane" id="control-sidebar-settings-tab">
          <form method="post">
            <h3 class="control-sidebar-heading">General Settings</h3>

            <div class="form-group">
              <label class="control-sidebar-subheading">
                Report panel usage
                <input type="checkbox" class="pull-right" checked>
              </label>

              <p>
                Some information about this general settings option
              </p>
            </div>
            <!-- /.form-group -->

            <div class="form-group">
              <label class="control-sidebar-subheading">
                Allow mail redirect
                <input type="checkbox" class="pull-right" checked>
              </label>

              <p>
                Other sets of options are available
              </p>
            </div>
            <!-- /.form-group -->

            <div class="form-group">
              <label class="control-sidebar-subheading">
                Expose author name in posts
                <input type="checkbox" class="pull-right" checked>
              </label>

              <p>
                Allow the user to show his name in blog posts
              </p>
            </div>
            <!-- /.form-group -->

            <h3 class="control-sidebar-heading">Chat Settings</h3>

            <div class="form-group">
              <label class="control-sidebar-subheading">
                Show me as online
                <input type="checkbox" class="pull-right" checked>
              </label>
            </div>
            <!-- /.form-group -->

            <div class="form-group">
              <label class="control-sidebar-subheading">
                Turn off notifications
                <input type="checkbox" class="pull-right">
              </label>
            </div>
            <!-- /.form-group -->

            <div class="form-group">
              <label class="control-sidebar-subheading">
                Delete chat history
                <a href="javascript:void(0)" class="text-red pull-right"><i class="fa fa-trash-o"></i></a>
              </label>
            </div>
            <!-- /.form-group -->
          </form>
        </div>
        <!-- /.tab-pane -->
      </div>
    </aside>
    <!-- /.control-sidebar -->
    <!-- Add the sidebar's background. This div must be placed
       immediately after the control sidebar -->
    <div class="control-sidebar-bg"></div>
  </div>
  <!-- ./wrapper -->

  <script type="text/javascript">
    $.ajaxSetup({
      headers: {
        'csrftoken': '{{ csrf_token() }}'
      }
    });
  </script>

  <!-- jQuery 3 -->
  <script src="{{asset('bower_components/jquery/dist/jquery.min.js')}}"></script>
  <!-- jQuery UI 1.11.4 -->
  <script src="{{asset('bower_components/jquery-ui/jquery-ui.min.js')}}"></script>
  <!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
  <script>
    $.widget.bridge('uibutton', $.ui.button);
  </script>
  <!-- Bootstrap 3.3.7 -->
  <script src="{{asset('bower_components/bootstrap/dist/js/bootstrap.min.js')}}"></script>
  <!-- Morris.js charts -->
  <script src="{{asset('bower_components/raphael/raphael.min.js')}}"></script>
  <script src="{{asset('bower_components/morris.js/morris.min.js')}}"></script>
  <!-- Sparkline -->
  <script src="{{asset('bower_components/jquery-sparkline/dist/jquery.sparkline.min.js')}}"></script>
  <!-- jvectormap -->
  <script src="{{asset('plugins/jvectormap/jquery-jvectormap-1.2.2.min.js')}}"></script>
  <script src="{{asset('plugins/jvectormap/jquery-jvectormap-world-mill-en.js')}}"></script>
  <!-- jQuery Knob Chart -->
  <script src="{{asset('bower_components/jquery-knob/dist/jquery.knob.min.js')}}"></script>
  <!-- daterangepicker -->
  <script src="{{asset('bower_components/moment/min/moment.min.js')}}"></script>
  <script src="{{asset('bower_components/bootstrap-daterangepicker/daterangepicker.js')}}"></script>
  <!-- datepicker -->
  <script src="{{asset('bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js')}}"></script>
  <!-- Bootstrap WYSIHTML5 -->
  <script src="{{asset('plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.all.min.js')}}"></script>
  <!-- DataTables -->
  <script src="{{asset('/bower_components/datatables.net/js/jquery.dataTables.min.js')}}"></script>
  <script src="{{asset('/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js')}}"></script>
  <!-- Slimscroll -->
  <script src="{{asset('bower_components/jquery-slimscroll/jquery.slimscroll.min.js')}}"></script>
  <!-- FastClick -->
  <script src="{{asset('bower_components/fastclick/lib/fastclick.js')}}"></script>
  <!-- AdminLTE App -->
  <script src="{{asset('js/adminlte.min.js')}}"></script>
  <!-- AdminLTE dashboard demo (This is only for demo purposes) -->
  <script src="{{asset('js/pages/dashboard.js')}}"></script>
  <!-- AdminLTE for demo purposes -->
  <script src="{{asset('js/demo.js')}}"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.1/jquery.validate.min.js"></script>

  <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
  @yield('script')
  <script>
    $(document).ready(function() {
      $("#diamondtable").DataTable();
    });
  </script>
</body>

</html>