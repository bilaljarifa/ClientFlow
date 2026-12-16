Invoice {{ $invoiceNumber }} has been issued.

Total: {{ $amount }} {{ $currency }}
@if ($dueDate)
Due date: {{ $dueDate }}
@endif
