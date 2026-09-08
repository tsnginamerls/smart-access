@include('errors.minimal', [
    'title'   => 'Too Many Requests',
    'code'    => '429',
    'heading' => 'Slow down a little',
    'message' => "You've made too many attempts. Please wait a moment before trying again.",
])
