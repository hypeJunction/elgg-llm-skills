# Elgg 7.0.0 to 7.2.0: changes since 7.0.0 (verbatim from the official changelog)

Source: `CHANGELOG.md` at tag `7.2.0` of https://github.com/Elgg/Elgg (`gh api 'repos/Elgg/Elgg/contents/CHANGELOG.md?ref=7.2.0'`), sections 7.2.0 down to 7.1.0. Wording and commit hashes are the changelog's own; nothing here is added by the skill authors. Contributor lists are omitted. Commit links: `https://github.com/Elgg/Elgg/commit/<hash>`.

Read this only when the target is 7.x (see `steps/6x-to-7x.md`). 7.2.0 was the latest 7.x on 2026-12-30 (`versions.json`).

The changelog groups entries as Features, Performance, Bug fixes and Deprecations; it has no "behaviour changes" or "breaking changes" heading for 7.1.0 to 7.2.0, so this file does not claim any. Versions 7.1.1 to 7.1.5 contain bug fixes only (7.1.2 lists no entries).

## 7.2.0 (2026-12-14)

### Features

* **webservices:**
  * support API key in a header [3b05e4986](https://github.com/Elgg/Elgg/commit/3b05e4986b13c3bfb45e52c1d489b692df33fd0a)
  * add support for Bearer user token [8a1681125](https://github.com/Elgg/Elgg/commit/8a1681125ffc8011ddd343b2933c1577e05f16df) closes [#15002](https://github.com/Elgg/Elgg/issues/15002)
  * track generation time of api keys [20a77cf34](https://github.com/Elgg/Elgg/commit/20a77cf3495298ef5ac10234334d9fb7b4d19db6) closes [#15163](https://github.com/Elgg/Elgg/issues/15163)
* **i18n:** added elgg_echo_first to return first matching translation [540e34b3a](https://github.com/Elgg/Elgg/commit/540e34b3a966dfbac585399f768143fb8341ab70)
* **views:** added helper function to output first existing view [1cfb95b46](https://github.com/Elgg/Elgg/commit/1cfb95b46dd049e55148cf446c363cc6f68156e5)

### Performance

* **session:** only store session data if there is a change [45cccc878](https://github.com/Elgg/Elgg/commit/45cccc878d34c697bb1b09e7ff6b9295e69b0917)

### Bug fixes

* **docs:** spelling in notifications guide [9506a3e00](https://github.com/Elgg/Elgg/commit/9506a3e009f76551832ff86f533e833281a60d20)

### Deprecations

* **users:** the prev_last_action metadata is deprecated for users [4b5313b00](https://github.com/Elgg/Elgg/commit/4b5313b000f447e9650188053271cdb6af23f16f)
* **engine:**
  * no need for ElggRelationship->getOriginalAttributes [27fd7c179](https://github.com/Elgg/Elgg/commit/27fd7c179e1c13e4ea7efdaa5dc50ff8fb930748)
  * there is no need for ElggEntity->getDatabase [f8dea9a1b](https://github.com/Elgg/Elgg/commit/f8dea9a1b68af2791df9ecf90f450afe9c135af7)
  * function elgg_get_view_extensions is deprecated [6c1c7c2d6](https://github.com/Elgg/Elgg/commit/6c1c7c2d6c15bfd88526c69fc766b98ba8fcda42)
  * obsolete elgg_list_entities_from_relationship_count [3659ebeb2](https://github.com/Elgg/Elgg/commit/3659ebeb219286810245b56bb9209e216dc272f6)
  * the function elgg_get_admins is deprecated [9cedabf9c](https://github.com/Elgg/Elgg/commit/9cedabf9c78dc99ba4bdc6f75faaacb60b9d90ee)
* **events:** trigger before/after event has been deprecated [7d4db4b9d](https://github.com/Elgg/Elgg/commit/7d4db4b9dfbdd79001c9df9ba84fcddf505c9408)
* **admin:** using admin notices has been deprecated [8b2a6aaa1](https://github.com/Elgg/Elgg/commit/8b2a6aaa10c8bb731dea09cc20ff967b91f1033a)

## 7.1.5 (2026-12-14)

### Bug fixes

* **webservices:** default api output [ba11ece6f](https://github.com/Elgg/Elgg/commit/ba11ece6f7ccfeefa6ab37562721b9a3dea699c4)

## 7.1.4 (2026-11-27)

### Bug fixes

* **notifications:** remove all obsolete preferences when saving them [72e4ceb76](https://github.com/Elgg/Elgg/commit/72e4ceb7696fd1e7038eaf41ac764c43b25312a3)
* **email:** sanitize the name of email addresses [6bf810368](https://github.com/Elgg/Elgg/commit/6bf8103681df39d8222e89289e9a4fb15a01781f)
* **blog:** preview should only create one blog [47848f30d](https://github.com/Elgg/Elgg/commit/47848f30dd9d9f72df59fe7d5dee91cbd8a0942f)
* **database:** correctly convert query parameters types [8c73a64f8](https://github.com/Elgg/Elgg/commit/8c73a64f8c7f43634bf2a0b5268ecbd62f930358) closes [#15170](https://github.com/Elgg/Elgg/issues/15170)
* **upgrades:**
  * correctly format upgrade progress [44439742d](https://github.com/Elgg/Elgg/commit/44439742d91c039378b1d15124c544d942b13dd1) closes [#15160](https://github.com/Elgg/Elgg/issues/15160)
  * prevent restarting completed upgrades [9212772e3](https://github.com/Elgg/Elgg/commit/9212772e3973538a59254c8a7bd9021fce89d612) closes [#15161](https://github.com/Elgg/Elgg/issues/15161)
* **plugins:** filtering plugins does not hide list items correctly [5674fcda5](https://github.com/Elgg/Elgg/commit/5674fcda52586b227397ab4cd1f16da2aafec1df)
* **css:** added row gap between system messages [f7abb19b7](https://github.com/Elgg/Elgg/commit/f7abb19b7c0090fcf2d4149585a4d28d5d7df4e0) closes [#15178](https://github.com/Elgg/Elgg/issues/15178)

## 7.1.3 (2026-11-05)

### Bug fixes

* **trash:** use correct language key [dbbefa2c6](https://github.com/Elgg/Elgg/commit/dbbefa2c6524605695cf4cfc0d4f7584b4afe504)
* **access:** correctly check access collection edit rights [749ff98a9](https://github.com/Elgg/Elgg/commit/749ff98a97f46712c6c99d0184464d48e131fc85)

## 7.1.2 (2026-10-21)

## 7.1.1 (2026-10-09)

### Bug fixes

* **upgrade:** show plugin name in upgrade listing [db8f4b270](https://github.com/Elgg/Elgg/commit/db8f4b270c4fbfdefeb8d0cf6c7f31fa010bcdd5) closes [#15159](https://github.com/Elgg/Elgg/issues/15159)
* **profile:** profile edit form fields show access next to field [408a118ba](https://github.com/Elgg/Elgg/commit/408a118ba6804ec6b4511268aa0662057b2b97dc)
* **view:** ensure page title when only provided to layout [9b1cc3836](https://github.com/Elgg/Elgg/commit/9b1cc38366b06c43123fefdb8a283e295c39cc46)
* **trash:** improved recovery destination handling [1bcf1b681](https://github.com/Elgg/Elgg/commit/1bcf1b681885f7cf88e635e3645e0e0240bcd54b)
* **css:** background color on html element conflicts with colorschemes [2efe4cc4c](https://github.com/Elgg/Elgg/commit/2efe4cc4c3f94fbf6e8ff1ca8b71c70d1de51d4c)

## 7.1.0 (2026-09-10)

### Features

* **entities:** header image capability for generic entity form [ba0896370](https://github.com/Elgg/Elgg/commit/ba08963708049637176e828d70cdccaa1ac57009) closes [#15110](https://github.com/Elgg/Elgg/issues/15110)
* **groups:** group membership can be by invitation only [c64ed5695](https://github.com/Elgg/Elgg/commit/c64ed5695c98ce8b68fa2d433035b9cd10c5070b)
* **i18n:** added generic translations keys for url and website [1abe8178f](https://github.com/Elgg/Elgg/commit/1abe8178f9744ea7a3fbaefe7bd700ea90585d26)
* **db:** mariaDB is the recommended database server [48b7bc7ca](https://github.com/Elgg/Elgg/commit/48b7bc7ca61ab8d47e6c36f590be7e6035168958) closes [#14945](https://github.com/Elgg/Elgg/issues/14945)
* **menus:**
  * filter menu items do not show on other user owned pages [7b8464354](https://github.com/Elgg/Elgg/commit/7b84643546529bb184f682663494e8f45b9724bb)
  * added optional admin parent item in entity menu for admin actions [345a02fe1](https://github.com/Elgg/Elgg/commit/345a02fe1962a703d72c84d4f7151397d6a373df)
* **comments:** comment count badge updates after ajax comment save [76dc78e2d](https://github.com/Elgg/Elgg/commit/76dc78e2dcfeb1813da6cf6c0a12a0edc4c491d0)
* **a11y:** set aria-current on selected menu items [1e5c0700c](https://github.com/Elgg/Elgg/commit/1e5c0700c002ec8f6266ab258059821ec15562f6)
* **content:** add generic entity controller [4afaafb89](https://github.com/Elgg/Elgg/commit/4afaafb89aa3533b1f80ce2cc27b669cd92e283f)
* **widgets:** added some javascript triggers to widget manipulation [b92688bca](https://github.com/Elgg/Elgg/commit/b92688bca30687a35d3cf405688bc00990a96c80)

### Performance

* **db:** add index to metadata table for entity_guid name [6b95a66ac](https://github.com/Elgg/Elgg/commit/6b95a66ac85d391f834786d96f921a90ce53b465)

### Bug fixes

* **db:** correctly invalidate query cache on insert/delete/update [62de9792c](https://github.com/Elgg/Elgg/commit/62de9792c852eb195529b780c4ddca364bfc8ac2) closes [#15140](https://github.com/Elgg/Elgg/issues/15140)
* **reportedcontent:** do not show report menu item in admin context [25576cdc7](https://github.com/Elgg/Elgg/commit/25576cdc7feb15d61dcf24a62d5d32dddd92cad4)
