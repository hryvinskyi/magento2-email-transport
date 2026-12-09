# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-09

### Added
- `Api\MessageReaderInterface`: reads a mail into a `Api\Data\MailSnapshotInterface` — its addresses
  (`Api\Data\MailAddressInterface`), subject, body (`Api\Data\MailBodyInterface`, `Api\Data\BodyType`) and attachments
  (`Api\Data\MailAttachmentInterface`, `Api\Data\AttachmentDisposition`). A part whose body is a stream that cannot
  be rewound is never read, so reading a mail never empties it before it is sent: such a file has no bytes and no
  size (null), and such a body leaves the snapshot without one.
- `Api\FailureReasonInterface`: why a mail transport refused a mail, from every cause of the exception.
- Delivery notes: `Api\Data\DeliveryNoteInterface`, `Api\Data\DeliveryOutcome`, `Api\DeliveryNoteFactoryInterface`
  and `Api\DeliveryNotesInterface`, for plugins on the mail transport to tell each other a mail was held or sent
  elsewhere.
- `Api\DeliveryVerdictInterface::decisive()`: the note that decides what became of a mail. The first hold wins over
  any redirect; otherwise the first redirect decides; otherwise no note does, and the mail went out as addressed.
- A mail sent while **Disable Email Communications** is Yes is noted as held.
