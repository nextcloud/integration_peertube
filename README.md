<!--
  - SPDX-FileCopyrightText: 2020 Nextcloud GmbH and Nextcloud contributors
  - SPDX-License-Identifier: CC0-1.0
-->
# Peertube integration in Nextcloud

This app adds a search provider for videos as well as a reference provider and a reference widget.
Supported video links:
* https://PEERTUBE_URL/w/VIDEO_ID
* https://PEERTUBE_URL/videos/watch/VIDEO_ID

## 🔧 Configuration

### Admin settings

There is a "Connected accounts" **admin** settings section to manage your supported/allowed instance list.

### Personal settings

Users can toggle the Peertube unified search provider and the link previews
in the "Connected accounts" **personal** settings section.

### Audit log

When the **admin_audit** app is enabled, the app writes these actions to the audit log. This version supports Nextcloud 33 to 35, where the entry has only the message. From Nextcloud 36, the operation below is in the `data.operation` field of the entry.

| Operation | Written when |
|---|---|
| `integration_peertube.admin_config.updated` | An admin changed the instance list in the "Connected accounts" admin section. The new list is written. |

## 🛠️ State of maintenance

While there are some things that could be done to further improve this app, the app is currently maintained with **limited effort**. This means:

* The main functionality works for the majority of the use cases
* We will ensure that the app will continue to work like this for future releases and we will fix bugs that we classify as 'critical'
* We will not invest further development resources ourselves in advancing the app with new features
* We do review and enthusiastically welcome community PR's

We would be more than excited if you would like to collaborate with us. We will merge pull requests for new features and fixes. We also would love to welcome co-maintainers.

If you are a customer of Nextcloud and you have a strong business case for any development of this app, we will consider your wishes for our roadmap. Please contact your account manager to talk about the possibilities.
