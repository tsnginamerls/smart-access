@include('errors.minimal', [
    'title'   => 'Server Error',
    'code'    => '500',
    'heading' => 'Something went wrong on our end',
    'message' => "We've logged the issue and we're on it. Please try again in a moment.",
])
