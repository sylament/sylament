---
title: Date-time picker
description: Fields for picking a date, a time, or both.
component: Sylament\Forms\Components\DateTimePicker
---

`DateTimePicker` is a form field that picks a date and a time with the browser's own input, and the forms package (`sylament/forms`) provides it.

Create one with `DateTimePicker::make()` and the name of the state it holds.

The example shows a start field: the label "Starts at", taken from the field's name, above a date and time input.
Pick 18 August 2026 at 14:30 and submit, and your code receives `'2026-08-18 14:30:00'`.

<Example name="forms/date-time-picker/simple" submit />

Your code receives the value as a string in the field's format, which is `Y-m-d H:i:s` for a date and a time.
Your server refuses a value that is not a date.
`validationMessages()` changes the message of that check under the `ValidDate` key, as [Validation](validation.md#changing-the-messages) explains.

When the form is bound to a record whose property is typed as a date object, your code receives that object instead.
A `DateTime` property gives a `DateTime`, and a `DateTimeImmutable` or `DateTimeInterface` property gives a `DateTimeImmutable`.
The example binds the field to the `publishedAt` property of a post, which is a `DateTimeImmutable`.
Pick 18 August 2026 at 14:30 and submit, and your code receives `new DateTimeImmutable('2026-08-18 14:30:00')`.

<Example name="forms/date-time-picker/record-object" record="Post" submit />

The preview binds the form to a post.

## Picking only a date or a time

`DatePicker::make()` creates a `DateTimePicker` that picks a date only, and `TimePicker::make()` one that picks a time only.

A `DatePicker` draws the browser's date input, and your code receives the date as `Y-m-d`.
A `TimePicker` draws the browser's time input, and your code receives the time as `H:i:s`.

The example shows a date field and a time field.
Submit `2026-03-01` as the start date and `09:30` as the opening time, and your code receives `'2026-03-01'` and `'09:30:00'`.

<Example name="forms/date-time-picker/date-and-time" submit />

`time(false)` turns the time off on a `DateTimePicker`, which makes it a date picker.
`date(false)` turns the date off and makes it a time picker.
The example shows a due date made with `time(false)`.
Submit `2026-03-01`, and your code receives `'2026-03-01'`.

<Example name="forms/date-time-picker/without-time" submit />

## Setting the minimum and maximum date

`minDate()` and `maxDate()` set the earliest and the latest date a picker accepts.
Your server refuses a value before the minimum or after the maximum, and accepts the bound itself.
Write a bound in the shape of the picker's input, such as `'2026-01-01'` for a `DatePicker`.
The input then carries it as its `min` or `max`, so the browser checks it too.
The example accepts bookings during 2026.
Submit `2025-12-31`, and the field shows a validation message.

<Example name="forms/date-time-picker/bounds" submit />

`minDate()` and `maxDate()` work through `afterOrEqual()` and `beforeOrEqual()`, which [Validation](validation.md#validating-dates) explains.

Inside a `<form>`, such as a panel's, the browser checks the bounds first.
It stops an invalid submit before it reaches your server.

Your server compares the time of a bound too, also for a `DatePicker`, whose input holds a date alone.
A `minDate()` of `'2026-01-01 08:00:00'` refuses `2026-01-01`, because that reads as midnight, so give a `DatePicker` a bound without a time.

A picker without a time whose bound is not a date PHP can read, such as `'2026-13-45'`, throws a `LogicException` when it renders.

## Hiding the seconds

`seconds()` sets whether a picker with a time asks for seconds, and it does by default.
`seconds(false)` stops the input at minutes, and your code receives the time without seconds.
The example shows an opening time without seconds.
Submit `09:30`, and your code receives `'09:30'`.

<Example name="forms/date-time-picker/seconds" submit />

## Choosing the stored format

`format()` sets the shape of the string your code receives, written as a PHP date format.
A record's string in that shape fills the field, and the input keeps drawing the value in the browser's own way.
The example formats an invoice date as day, month and year.
Submit `2026-03-01`, and your code receives `'01.03.2026'`.

<Example name="forms/date-time-picker/format" submit />

The format applies to a form with no record and to a record property typed as a string.
A property typed as a date object makes your code receive that object, as the opening explains.

## Setting the time steps

`hoursStep()`, `minutesStep()` and `secondsStep()` set the interval of the time a picker accepts, in hours, minutes or seconds.
The picker turns the interval into the input's `step`, in seconds, as [Field features](fields.md#setting-the-step) describes for `step()`.
`minutesStep(5)` makes it 300, and `hoursStep(2)` makes it 7200.
The example shows an opening time that moves in 15-minute steps, with `minutesStep()`.

<Example name="forms/date-time-picker/steps" />

Inside a `<form>`, the browser stops a submit whose time is off the step before it reaches your server.

Only one interval applies.
`secondsStep()` wins over `minutesStep()`, which wins over `hoursStep()`, and a step of 1 counts as none.

## Setting the timezone

`timezone()` sets the timezone the user reads and enters the value in, written as a name such as `'Europe/Bratislava'`.
Without it, the field uses PHP's default timezone, and nothing is converted.
The example shows a start time in Bratislava.
Pick 4 July 2026 at 14:30 and submit, and your code receives `'2026-07-04 12:30:00'`.

<Example name="forms/date-time-picker/timezone" submit />

The preview's PHP runs in UTC.

Your code receives the value converted to PHP's default timezone.
The field reads a string from a record or `default()` in PHP's default timezone, and shows it in the field's timezone.

A date-only field (`DatePicker`, or `time(false)`) has no clock to convert, so `timezone()` leaves the day the user picks as the day your code receives.
