@include('components.alert', [
    'type' => $type ?? 'danger',
    'message' => $message ?? null,
    'messages' => $messages ?? null,
    'attributes' => $attributes,
])

