@include('errors.layout', [
    'code' => '403',
    'title' => 'Access Denied',
    'message' => 'You do not have permission to view this page or perform this action. Please contact your Super Admin or Partner for access.',
    'illustration' => '<img src="' . asset('images/error-403.png') . '" alt="403 Access Denied" style="width: 100%; max-width: 520px; height: auto; display: block;">',
])
