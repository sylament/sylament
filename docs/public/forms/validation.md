---
title: Validation
description: The constraints a form field checks before your code receives its value.
---

Validation is the check your server makes on a form's values before your code receives them.
The forms package (`sylament/forms`) turns what a field's methods ask for into constraints of Symfony's validator, which Symfony's [Validation](https://symfony.com/doc/current/validation.html) describes.
The form checks them when the user submits it.
A violation shows as a message beneath its field.

After a failed submit, the form checks again on every request.
A message therefore disappears at the next request after the user fixes the value.
A field made `live()` sends such a request at each change, as [Reactive fields](reactive-fields.md) explains.
An empty text skips every constraint but those that require a value, such as `required()` and `accepted()`.
An optional field therefore accepts an empty text, whatever constraints on its content it holds.

## Common constraints

Every form field takes the constraints of this group.

### Requiring a value

`required()` requires the user to give the field a value, and marks its label with an asterisk.
A text of only spaces counts as empty, and `0` counts as a value.
`Checkbox` and `Toggle` read it differently, as [Checkbox](checkbox.md#requiring-the-checkbox-to-be-checked) and [Toggle](toggle.md#making-the-toggle-required) explain.

The full name is required, and submitting the preview empty shows "This value should not be blank." beneath the field.

<Example name="forms/validation/required" submit />

A text input also carries the native `required` attribute.
A resource's create and edit pages draw a `<form>` element, so the browser stops the submit of an empty input there.
The preview has no `<form>` element, so its submit reaches your server.

A field bound to a record is required without `required()` when the record's property does not accept `null`.
The property's type or its setter's says so, as Symfony's PropertyInfo reads it, and the Doctrine mapping plays no part.
`required(false)` makes such a field optional again.

The title is required because the post's `title` property does not accept `null`, and submitting the preview empty shows the message beneath the field.

<Example name="forms/validation/derived-required" record="Post" submit />

The preview binds the form to a post.

`markAsRequired()` shows the asterisk without a constraint on your server, for a value your own code checks.
It also sets the `required` attribute on an input that takes it, such as a text input.
`markAsRequired(false)` drops both from a `required()` field, whose value your server still requires.

The company field shows the asterisk, but your server checks nothing.
Submitting the preview empty shows no message, and your code receives `'company' => null`.

<Example name="forms/validation/marked-as-required" submit />

`filled()` is the reverse: it requires a value on your server without the asterisk or the attribute.

The company field shows no asterisk, and submitting the preview empty shows a message beneath it.

<Example name="forms/validation/filled" submit />

| Method | What it does |
| --- | --- |
| `required(null)` | Takes back a requirement an earlier call declared, so the bound record's property decides again |

### Accepting a null value

`nullable()` declares the field optional, which a requirement derived from the record's property does not override.
A later `required()` replaces it, and the field's other constraints still check a value the user enters.
Use it for a value your own code replaces before the record is saved.

The title would be required because the post's `title` property does not accept `null`, and `nullable()` lifts that.
Submitting the preview empty shows no message, and your code receives `'title' => null`.

<Example name="forms/validation/nullable" record="Post" submit />

The preview binds the form to a post.

### Adding Symfony constraints

`constraint()` adds one constraint of the Validator to the field, and `constraints()` adds a list of them.
Both take a condition as their second argument, which adds the constraint only while it is true.
Symfony's [Validation Constraints Reference](https://symfony.com/doc/current/reference/constraints.html) lists every one you can add.

The IBAN field checks its value with Symfony's `Iban` constraint.
Submitting the preview with a value that is no IBAN shows a message beneath the field.

<Example name="forms/validation/constraint" submit />

A constraint you add skips an empty text, like every constraint that does not require a value.
A constraint class of your own runs on an empty text too when it implements `Sylament\Schemas\Validation\Contracts\ImplicitConstraint`.
To change the value a constraint checks, use `mutateStateForValidationUsing()`, which [Field lifecycle](field-lifecycle.md#changing-the-state-your-server-validates) explains.

### Changing the messages

`validationMessages()` replaces the message of a constraint, keyed by the constraint's class.
The classes of `Sylament\Forms\Validation` hold the constraints Symfony lacks, and a section names the class its methods build where it differs from the method's name.
`RequiredValue` is the key for `required()`, `filled()` and the methods that require a value depending on other fields.
`Checkbox` uses `NotBlank` instead, and `Toggle` uses `NotNull`.
`MatchesField` is the key for `same()` and `confirmed()`, and `different()` reads its `notMessage` option.
`DateComparison` is the key for the date methods, `Prohibited` for the prohibit methods, `UniqueValue` for `unique()`, `ExistingValue` for `exists()` and `Distinct` for `distinct()`.

A string value sets the constraint's `message`.
An array sets the options of a constraint that has several, by name.
`Length` has `minMessage`, `maxMessage` and `exactMessage` and no `message`, so it takes the array form.
A name the constraint lacks throws a `LogicException` that lists the names it has, and a key no constraint of the field matches is ignored.
A message can be translatable, made by Symfony's `t()`.

Submitting the username empty shows "Choose a username.", and submitting it with one or two characters shows "Use at least 3 characters."

<Example name="forms/validation/messages" submit />

The message of a constraint nested in another, such as one given to `nestedRecursiveConstraint()`, changes the same way.

A catalogue of your application rewords a message for every field, as [Translations](../customization/translations.md#overriding-a-validation-message) explains.

### Checking the database

`unique()` requires that no record of an entity holds the value, and `exists()` requires that one does.
Both take the entity class and the mapped property to look at, run one Doctrine query, and skip an empty value without querying.
Without an entity, they take the class of the record the form is bound to, and with neither they add no constraint.
Without a property, they take the field's name.

The query runs through the entity manager, so a Doctrine filter hides rows from it as from every other query.
A row a filter hides reads as free to `unique()`.

On an edit form, `unique()` leaves the bound record out of the check, so it does not collide with itself.
`ignoreRecord: false` checks that record too, and `ignorable:` leaves another record out instead.

The email must belong to no author, and submitting `ada@example.com` shows "This value is already taken." beneath the field.

<Example name="forms/validation/unique" submit />

The preview reads the docs fixtures, whose authors include `ada@example.com`.

A unique column answers a duplicate with a database error unless the field declares `unique()` or the entity declares Symfony's `#[UniqueEntity]`, which shows the message under the field.

`exists()` takes the entity, the property and `modifyQueryUsing:` as `unique()` does, and checks an array value, such as a multiple select's, in one query.

The author email must belong to an author, and submitting `ghost@example.com` shows "The selected value does not exist." while `grace@example.com` passes.

<Example name="forms/validation/exists" submit />

`modifyQueryUsing:` narrows the query, in `unique()` and `exists()` alike.
Its closure receives the query under `$query`, and the record's alias is `record`.

The title must be new among the published posts.
Submitting `Getting started with Symfony` shows a message, and `Testing a Symfony application`, a post in review, passes.

<Example name="forms/validation/unique-query" submit />

The preview reads the docs fixtures, whose posts include both titles.

<UtilityInjection set="field" extras="Field::unique" />

| Method | What it does |
| --- | --- |
| `uniqueValidationIgnoresRecordByDefault()` | Sets whether `unique()` leaves the bound record out when `ignoreRecord:` is not given, which it does by default; takes `false` to check the record too |

### Comparing with another field

`confirmed()` requires the field to hold the value of a field named like it with `_confirmation` added.
`same()` requires the value of the field at a path you give, and `different()` requires another one.
Each reads the value the other field holds when the form is validated, and a message names the other field by its label.

A path is relative to the container the field sits in, and each `../` climbs one container.
A path that starts with `/`, or one given with `isStatePathAbsolute: true`, is read from the root of the Live Component that holds the form.
It includes the form's state path, such as `/data.email`, as [Utility injection](../support/utility-injection.md#getting-another-fields-state) explains.

The password must match the confirmation, and submitting two different values shows "This value must match Password confirmation." beneath the password.

<Example name="forms/validation/confirmed" submit />

A field left empty skips the check, and `same()` fails a filled field compared with an empty one.

The repeated email must equal the email, and `different()` is its opposite.
Submitting two different emails shows "This value must match Email." beneath the repeated email.

<Example name="forms/validation/same" submit />

`gt()`, `gte()`, `lt()` and `lte()` compare the value with the other field's as PHP does.
Two numeric texts compare by their number, and any other two by their characters.
They add no constraint while the other field is empty, so give that field `required()` when the comparison must always hold.
`gt()` and `lt()` build `GreaterThan` and `LessThan`.
`gte()` and `lte()` build the constraints `minValue()` and `maxValue()` build, so a message set for one of those classes changes both.

The maximum number of guests must be at least the minimum.
Submitting 4 as Min guests and 2 as Max guests shows a message beneath Max guests.

<Example name="forms/validation/compare" submit />

### Restricting the allowed values

`in()` requires the value to be one of the values you list, and `notIn()` requires it to be none of them.
`multipleOf()` requires a number that divides by the number you give.
`in()` takes a list, which can hold a backed enum's cases, or a text of values separated by commas.
On an option field, a list given to `in()` replaces the check against the field's own options.
Both methods build `Choice`, so a message keyed `Choice` changes both, and `multipleOf()` builds `DivisibleBy`.

The plan must be one of three names, and submitting `gold` shows a message beneath the field.

<Example name="forms/validation/in" submit />

The bottles must come in sixes, and submitting `10` shows "This value should be a multiple of 6." beneath the field.

<Example name="forms/validation/multiple-of" submit />

`distinct()` requires a value no other item of the same repeater holds, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains.

### Requiring a value depending on other fields

`requiredIf()` requires the field when another field holds one of the values you give, and `requiredUnless()` when it holds none of them.
`requiredIfAccepted()` and `requiredIfDeclined()` require it when another field is on or off.
`requiredWith()`, `requiredWithAll()`, `requiredWithout()` and `requiredWithoutAll()` require it when some or all of several fields are filled or empty.
A path works as in [Comparing with another field](#comparing-with-another-field).
The methods that take several paths accept a list or a text of paths separated by commas.

The phone is required only when the contact method is Phone.
Submitting the preview with Phone chosen and no phone shows a message beneath the phone.

<Example name="forms/validation/required-if" submit />

The other field's type decides how the value matches.
A text input's `'1'` matches `1`, and a checkbox's `true` matches `true`, but a `'1'` does not match `true`.

The phone is required while the email is empty, so submitting the preview with neither shows a message beneath the phone.

<Example name="forms/validation/required-without" submit />

The newsletter email is required once the checkbox is checked, and `requiredIfDeclined()` is its opposite.
Submitting the preview with the box checked and no email shows a message beneath the newsletter email.

<Example name="forms/validation/required-if-accepted" submit />

These methods show no asterisk.
`markAsRequired()` adds one, but it also sets the native `required` attribute, so pass it a condition that holds exactly when the requirement does.
A field bound to a property that does not accept `null` is already required, so call `nullable()` on it first.

### Validating the format

`alpha()`, `alphaDash()`, `alphaNum()` and `ascii()` restrict the characters of a text: letters only, letters with numbers, dashes and underscores, letters with numbers, and ASCII characters.
They build `Alpha`, `AlphaDash`, `AlphaNum` and `Ascii`, and the first three refuse a trailing newline.

The slug accepts letters, numbers, dashes and underscores, and submitting `my slug` shows a message beneath the field.

<Example name="forms/validation/alpha-dash" submit />

`uuid()` and `ulid()` require an identifier of that kind, and `uuid()` accepts a UUID of any version, the nil UUID included.

The reference must be a UUID, and submitting `12345` shows a message beneath the field.

<Example name="forms/validation/uuid" submit />

`ip()` requires an IPv4 or an IPv6 address, and `ipv4()` and `ipv6()` require one of them.

The server address must be an IP address, and submitting `server.local` shows a message beneath the field.

<Example name="forms/validation/ip" submit />

`macAddress()` requires a MAC address.
The device address must be a MAC address, and submitting `00:1A:2B` shows "This value is not a valid MAC address." beneath the field.

<Example name="forms/validation/mac-address" submit />

`json()` requires text that decodes as JSON.
The payload must hold JSON, and submitting `{name: 1}` shows "This value should be valid JSON." beneath the field.

<Example name="forms/validation/json" submit />

`hexColor()` requires a color in hexadecimal notation, such as `#0ea5e9`, with or without an alpha pair, and refuses a color name or a `rgb()` color.
It builds `CssColor`, and `macAddress()`, `json()`, `uuid()`, `ulid()` and `ip()` build the constraint of their own name.
The brand color must be a hexadecimal color, and submitting `red` shows "This value is not a valid CSS color." beneath the field.

<Example name="forms/validation/hex-color" submit />

`email()` and `url()` check an address's syntax and set the type of the input, so [Text input](text-input.md#choosing-the-kind-of-input) explains them.

| Method | What it does |
| --- | --- |
| `string()` | Requires the value to be a string, with Symfony's `Type` constraint |
| `activeUrl()` | Requires a URL whose host has a DNS record, which your server looks up each time it validates |

### Matching a regex

`regex()` requires the value to match a regular expression, and `notRegex()` requires it not to.
A field holds one `regex()` pattern, so a later call replaces the earlier one.
Both methods build `Regex`.

The postcode must hold five digits with an optional space after the third, and submitting `1234` shows a message beneath the field.

<Example name="forms/validation/regex" submit />

`startsWith()` requires the value to begin with one of the texts you give, and `doesntStartWith()` with none of them.
A list holds the texts, and a text of values separated by commas splits at each comma without trimming spaces.
`startsWith()` and `doesntStartWith()` build `StartsWith`.

The website must start with `https://`, and submitting `http://example.com` shows a message beneath the field.

<Example name="forms/validation/starts-with" submit />

`endsWith()` and `doesntEndWith()` check the end of the value in the same way, and build `EndsWith`.

The invoice file must end with `.pdf` or `.xml`, and submitting `invoice.docx` shows a message beneath the field.

<Example name="forms/validation/ends-with" submit />

### Validating dates

`after()` requires a date later than another, and `afterOrEqual()`, `before()` and `beforeOrEqual()` require the other comparisons.
The argument is the date itself, a text PHP's `strtotime()` reads such as `'today'` or `'2026-01-01'`.
It can also be the path of another field that holds a date.
Your server resolves it on every check, so a comparison with another field follows that field as the user changes it.
A comparison with a field that is empty or holds no date adds nothing, so give that field `required()` when the comparison must always hold.

The end date must come after the start date, and submitting an end date before the start date shows a message beneath the end date.

<Example name="forms/validation/date-range" submit />

The birth date must lie before today, and submitting today's date shows a message beneath the field.

<Example name="forms/validation/date-literal" submit />

`minDate()` and `maxDate()` register `afterOrEqual()` and `beforeOrEqual()` for a date picker, as [Date-time picker](date-time-picker.md#setting-the-minimum-and-maximum-date) explains.

| Method | What it does |
| --- | --- |
| `dateComparisonRule()` | Registers one comparison from an operator constant of `DateComparison` (`AFTER`, `AFTER_OR_EQUAL`, `BEFORE`, `BEFORE_OR_EQUAL`), which the four methods call |

### Prohibiting a value

`prohibited()` requires the field to stay empty, and takes a condition that applies it only while the condition is true.
`prohibitedIf()` requires it to stay empty when another field holds one of the values you give, and `prohibitedUnless()` when it holds none of them.

The custom domain must stay empty on the free plan, and submitting a domain with Free chosen shows "This value is prohibited." beneath the field.

<Example name="forms/validation/prohibited-if" submit />

`prohibits()` puts the check on the field you call it on: when the field is filled, the fields you name must be empty.

The coupon code cannot be combined with a gift card.
Submitting both shows "This value cannot be combined with Gift card code." beneath the coupon code.

<Example name="forms/validation/prohibits" submit />

## Limiting the length

`TextInput` and `Textarea` take `minLength()` and `maxLength()`, which limit the number of characters the value holds, and `length()`, which requires an exact number.

The browser receives the matching `minlength` and `maxlength` attributes, and stops the user typing past the maximum.
Your server counts the characters of the submitted value with Symfony's `Length` constraint, which a message keyed `Length` changes through its `minMessage`, `maxMessage` and `exactMessage`.

The username must hold 3 to 20 characters, and submitting the preview with one or two shows a message beneath the field.

<Example name="forms/validation/length" submit />

On a `numeric()` input your server counts every character, the sign and the decimal point included.
The browser ignores `maxlength` there, so limit a number's size with `minValue()` and `maxValue()`.

## Limiting the value

`TextInput` takes `minValue()` and `maxValue()`, which set the smallest and the largest number the field accepts.

The browser receives them as the `min` and `max` attributes.
Your server compares the submitted value with both bounds, with Symfony's `GreaterThanOrEqual` and `LessThanOrEqual` constraints.

Use them on a field marked `numeric()` or `integer()`, which rejects a value that is no number.
Text that is no number compares with a bound by its characters.

The quantity must lie between 1 and 20, and a value outside the bounds shows a message beneath the field when the form is submitted.

<Example name="forms/validation/value-bounds" submit />

## Limiting the number of items

`CheckboxList`, `Repeater` and `Select` take `minItems()` and `maxItems()`, which set the fewest and the most items the field accepts.

A `Select` counts its options only with `multiple()`.
Its dropdown control refuses a choice past the maximum with the message of its `maxItemsMessage()`, which [Select](select.md#selecting-multiple-options) explains.
A `Repeater` at its maximum stops offering its add action.
Your server counts the items of the submitted list with Symfony's `Count` constraint, which a message keyed `Count` changes through its `minMessage` and `maxMessage`.

The tags field accepts two or three tags, and submitting the preview with one shows a message beneath the field.

<Example name="forms/validation/item-limits" submit />

## Requiring acceptance

`Checkbox` and `Toggle` take `accepted()`, which requires the user to turn the field on, and `declined()`, which requires it off.
They build Symfony's `IsTrue` and `IsFalse`, the keys of their messages, and run on an empty value too.

The terms must be accepted, and submitting the preview with the checkbox unchecked shows "This value should be true." beneath it.

<Example name="forms/validation/accepted" submit />

## Validating each value

`CheckboxList`, `FileUpload`, `Select`, `TagsInput` and `ToggleButtons` take `nestedRecursiveConstraint()`, which adds a Symfony constraint that each value of the field's list must satisfy.
`nestedRecursiveConstraints()` adds several.

The constraints apply only while the field's value is a list, and both methods take a condition as their second argument.
A value that fails shows the constraint's message beneath the field.

Each keyword holds at most 20 characters, and submitting the preview with a longer one shows a message beneath the field.

<Example name="forms/validation/each-value" submit />
