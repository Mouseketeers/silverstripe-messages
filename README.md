# SilverStripe Messages

A SilverStripe module for sending and managing messages to members. It provides an admin interface for individual and group messages, an email channel, an optional Firebase Cloud Messaging push channel, and an extension point for additional delivery channels.

## Requirements

- PHP 8.3 or later
- SilverStripe Framework 6
- SilverStripe Admin 3
- SilverStripe Assets 3
- Symbiote Queued Jobs 6

## Installation

Install the module with Composer:

```sh
composer require mouseketeers/silverstripe-messages
```

Then rebuild the SilverStripe manifest and database through your project's usual `dev/build` process. The module adds a **Messages** section in the CMS with **Messages** and **Group Messages**.

## Sending an individual message

In the CMS, create a Message, select a recipient and one or more delivery channels, enter a title and body, then choose **Send Message**. The module records the message and its sent status. Sent messages can be sent again using **Resend**.

Messages can also be created and sent from application code:

```php
use Mouseketeers\Messages\Message;
use SilverStripe\Security\Member;

$member = Member::get()->byID($memberID);

$message = Message::create([
    'MemberID' => $member->ID,
    'Title' => 'Account update',
    'Body' => '<p>Your account has been updated.</p>',
    'Channels' => json_encode(['email']),
]);

if (!$message->send()) {
    // Inspect $message->getSendFailureReason() for a diagnostic.
}
```

If no channels are selected, `Message::send()` uses `Message.default_channels` when configured; otherwise it defaults to `email`. In the CMS, configure default selections with:

```yaml
Mouseketeers\Messages\Message:
  default_channels:
    - email
```

## Group messages

Create a Group Message in the CMS, select one or more recipient groups, choose channels, and select **Send Message**. The module queues a job to create and deliver an individual message to each group member. The project must have the Queued Jobs module configured and its job runner operating for delivery to complete.

Group message bodies are rendered separately for each member with `FirstName` and `Surname` available as template data. SilverStripe shortcodes in the body are parsed before rendering. Members who already have a message associated with that group message are skipped during processing.

## Delivery channels

### Email

The email channel sends to the selected member's email address. The sender address is resolved in this order:

1. `Message.default_from_email`
2. The current `SiteConfig` `DefaultFromEmail`
3. SilverStripe's configured admin email

The email uses the `Email/MessageEmail` template and includes the message body, optional image and optional video link. Configure a mail transport in the consuming SilverStripe project.

### Firebase push notifications

`PushMessageChannel` can send through Firebase Cloud Messaging HTTP v1. It requires a member field named `PushNotificationToken`, a Firebase service account JSON file readable by the PHP process, and the Firebase project ID. Register and configure the channel in the consuming project's YAML:

```yaml
Mouseketeers\Messages\Service\MessageDispatcher:
  channel_classes:
    email: Mouseketeers\Messages\Channel\EmailChannel
    push_message: Mouseketeers\Messages\Channel\PushMessageChannel

Mouseketeers\Messages\Channel\PushMessageChannel:a
  firebase_project_id: 'your-firebase-project-id'
  service_account_file: 'app/firebase-service-account.json'
  notification_title: 'New message'
  notification_url_pattern: '/message/{id}'
```

The service account path may be absolute or relative to `BASE_PATH`. Keep the credentials outside version control and restrict access to the file. The notification title and URL pattern support `{id}` and `{title}` placeholders. The default URL pattern is `/message/{id}`.

A project can also provide `sendMessagePush` and `beforeSendMessagePush` extensions on `Message` to implement or customize push delivery. A custom `sendMessagePush` implementation should return a truthy result when delivery succeeds.

### Adding a channel

Implement `Mouseketeers\Messages\Channel\MessageChannelInterface` and register the code-to-class mapping with `MessageDispatcher`:

```yaml
Mouseketeers\Messages\Service\MessageDispatcher:
  channel_classes:
    email: Mouseketeers\Messages\Channel\EmailChannel
    my_channel: App\Messages\MyMessageChannel
```

A channel must implement `code()`, `label()`, `canSend(Message $message)`, and `send(Message $message)`. `canSend()` determines whether it is available for that message; `send()` should return `true` only when delivery succeeds.

## Subsites

When `silverstripe/subsites` is installed, the module automatically adds subsite-aware fields and uses the selected subsite's theme when rendering email messages.
