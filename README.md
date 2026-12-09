# Email Transport for Magento 2

Reads the mail Magento sends — its addresses, its body and the files it carries — describes why a mail transport
refused a mail, and lets the plugins on the mail transport leave notes about a mail for each other.

It names none of the modules that use it. A module that holds mail back or sends it elsewhere leaves a note; a module
that reports on mail reads the notes. Neither needs to know the other.

## Requirements
- Magento Open Source or Adobe Commerce 2.4.8 or later (`magento/framework` 103.0.8, the first release whose mail is
  built on Symfony Mime).
- PHP 8.3, 8.4 or 8.5.

## Installation
Run from the Magento root.

```
composer require hryvinskyi/magento2-email-transport:"^1.0"
bin/magento module:enable Hryvinskyi_EmailTransport
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

The module has no settings and no admin screens.

## What it offers

All of them are service contracts under `Api/`, marked `@api`.

### Reading a mail
`MessageReaderInterface::read()` gives a `MailSnapshotInterface`: the From, To, Cc, Bcc and Reply-To addresses, the
subject, the body and the attachments, as the mail is at that moment.

- Addresses are trimmed and in lower case. A header entry without an address is left out.
- The body is the first HTML text found walking the parts depth-first, else the first plain text. A file part, or a
  text part marked as an attachment, is never the body. The text is decoded.
- Every file part is an attachment, with its file name (`attachment` when the mail gives none), its media type, its
  decoded bytes and their size, its disposition (`attachment` or `inline`; any other value reads as `attachment`) and
  the Content-ID the body refers to it by, when the mail gave one. A file whose bytes come from a stream that cannot
  be rewound has no bytes and no size (`getContent()` and `getSize()` return null).
- A mail of another class than Magento's `EmailMessage` gives its addresses and subject, with no body and no
  attachments.

Reading a part reads its body, and a part whose body is a stream that cannot be rewound (a pipe, a remote file) is
empty afterwards: the transport would send it empty. The reader therefore never reads such a part. A file of that
kind is read without its bytes, and a body of that kind is not read, so the mail has no body in the snapshot. The
transport still sends every byte. Magento builds every part from a string, which can be read any number of times.

### Describing a failure
`FailureReasonInterface::describe()` names every cause of a transport exception, outermost first, joined by ` — `.
A transport usually wraps the mail server's answer in an exception that only says sending failed; the answer itself
is in the chain. Empty messages and messages an outer cause already said are left out.

### Delivery notes
A plugin on `Magento\Framework\Mail\TransportInterface::sendMessage()` that does not send a mail as it was addressed
leaves a note on it; a plugin further out reads the notes after the send returns.

- `DeliveryNoteFactoryInterface::held($reason)` — the mail was not handed to a mail server.
- `DeliveryNoteFactoryInterface::redirected($deliveredTo, $reason)` — the mail went to the given addresses instead of
  its recipients.
- `DeliveryNotesInterface::add($message, $note)` and `DeliveryNotesInterface::of($message)`.
- `DeliveryVerdictInterface::decisive($notes)` — the note that decides what became of the mail: the first hold,
  whatever was noted before or after it; else the first redirect; else none (null), and the mail went out as it was
  addressed. Every module that reads the notes asks it, so they all reach the same verdict.

A note is valid by construction: a redirect names at least one address, a hold names none, and both give a reason.
The reason is a sentence for people, already translated. Notes belong to the mail object and are dropped with it.

The module leaves one note itself: while **Stores › Configuration › Advanced › System › Mail Sending Settings ›
Disable Email Communications** is Yes for the store view a mail is sent from, the mail is noted as held. Magento's
own plugin then sends it to nobody and reports no error; the note is how a plugin further out learns that.

## License
MIT. See [LICENSE](LICENSE).
