---
description: 'The date-only field: a `DateTimePicker` whose `hasTime()` is a constant `false`.'
ports:
  - vendor/filament/forms/src/Components/DatePicker.php
owns:
  - packages/forms/src/Components/DatePicker.php
---
# DatePicker (forms)

`Sylament\Forms\Components\DatePicker` is a [`DateTimePicker`](date-time-picker.md) whose `hasTime()` is a constant `false`, so it renders `<input type="date">`, formats state as `Y-m-d`, emits no default `step`, and [widens a bound carrying a time to its whole day](date-time-picker.md#a-date-only-controls-bound-covers-its-whole-day), for its native `min` / `max` attributes and its constraints alike.

Everything else is the parent's and is tracked in [date-time-picker.md](date-time-picker.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`hasTime()`](../../../packages/forms/src/Components/DatePicker.php), constant `false` | [`DatePicker::hasTime()`](../../../vendor/filament/forms/src/Components/DatePicker.php) | done | — | [semantics](date-time-picker.md#every-bound-is-parsed-and-written-in-the-inputs-shape-for-the-attribute-not-for-the-constraint) · [semantics](date-time-picker.md#a-date-only-controls-bound-covers-its-whole-day) |
