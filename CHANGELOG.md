# Changelog

## [0.3.5](https://github.com/sidis405/lakeview-php-sdk/compare/v0.3.4...v0.3.5) (2026-11-14)


### Refactors

* pacing rules live in one place ([#41](https://github.com/sidis405/lakeview-php-sdk/issues/41)) ([cc79d40](https://github.com/sidis405/lakeview-php-sdk/commit/cc79d409aa9baab18f7de11099124f697ebf033d))

## [0.3.4](https://github.com/sidis405/lakeview-php-sdk/compare/v0.3.3...v0.3.4) (2026-11-14)


### Refactors

* Operation::refresh() uses the typed send helper ([#38](https://github.com/sidis405/lakeview-php-sdk/issues/38)) ([1d28203](https://github.com/sidis405/lakeview-php-sdk/commit/1d2820369a2c99f944aac54f1d25b0b7eb6fd720))

## [0.3.3](https://github.com/sidis405/lakeview-php-sdk/compare/v0.3.2...v0.3.3) (2026-11-14)


### Refactors

* resource methods get their DTO through one typed send helper ([#35](https://github.com/sidis405/lakeview-php-sdk/issues/35)) ([f0ebf4c](https://github.com/sidis405/lakeview-php-sdk/commit/f0ebf4c22cdf200ac46a5d67c3316b1230d49b67)), closes [#34](https://github.com/sidis405/lakeview-php-sdk/issues/34)

## [0.3.2](https://github.com/sidis405/lakeview-php-sdk/compare/v0.3.1...v0.3.2) (2026-11-14)


### Features

* carry Operation status_reason; sync the spec from lakeview origin/main ([#32](https://github.com/sidis405/lakeview-php-sdk/issues/32)) ([624acc3](https://github.com/sidis405/lakeview-php-sdk/commit/624acc3217fe959df0bbade7b2dc34dbf2425583)), closes [#31](https://github.com/sidis405/lakeview-php-sdk/issues/31)

## [0.3.1](https://github.com/sidis405/lakeview-php-sdk/compare/v0.3.0...v0.3.1) (2026-11-14)


### Documentation

* cut the README to what a client needs; comments say why only ([#28](https://github.com/sidis405/lakeview-php-sdk/issues/28)) ([a5b4299](https://github.com/sidis405/lakeview-php-sdk/commit/a5b42998146c9b237ed95394f04037b76c670e31)), closes [#27](https://github.com/sidis405/lakeview-php-sdk/issues/27)

## [0.3.0](https://github.com/sidis405/lakeview-php-sdk/compare/v0.2.1...v0.3.0) (2026-11-14)


### ⚠ BREAKING CHANGES

* resource methods no longer throw \LogicException on a 4xx or 5xx response. Callers that catch \LogicException and unwrap getPrevious() must catch LakeviewRequestException (or a subclass) instead.

### Features

* add account()-&gt;embedOrigins() for the account's embed origins ([#25](https://github.com/sidis405/lakeview-php-sdk/issues/25)) ([4a146fe](https://github.com/sidis405/lakeview-php-sdk/commit/4a146fe74bf09fa3eecdd15d1136fa0b9e47b5b2))
* resource methods throw the typed Lakeview exception ([#23](https://github.com/sidis405/lakeview-php-sdk/issues/23)) ([7e5fa91](https://github.com/sidis405/lakeview-php-sdk/commit/7e5fa911c0c979b73260d7f4cfce8188a2ae2b91))
* wire the overage budget, asset update, audio track, duplicate check and caption translation requests ([#24](https://github.com/sidis405/lakeview-php-sdk/issues/24)) ([b59ab42](https://github.com/sidis405/lakeview-php-sdk/commit/b59ab424a3334f282fccfc1dab1b34f4204bca18))

## [0.2.1](https://github.com/sidis405/lakeview-php-sdk/compare/v0.2.0...v0.2.1) (2026-07-17)


### Features

* add typed live transcript playback data ([#17](https://github.com/sidis405/lakeview-php-sdk/issues/17)) ([9dc8a2a](https://github.com/sidis405/lakeview-php-sdk/commit/9dc8a2a6b240d3da6895ad05cc34ba55a9c80011))

## [0.2.0](https://github.com/sidis405/lakeview-php-sdk/compare/v0.1.1...v0.2.0) (2026-07-10)


### ⚠ BREAKING CHANGES

* Removed VideoData::$sourceFetchInProgress.

### Features

* live relay-mode surface (whep_url, recording_pending), drop source_fetch_in_progress ([beb7bcb](https://github.com/sidis405/lakeview-php-sdk/commit/beb7bcb70a07ec9d91f06046f052cfaa6a69c8c6))

## [0.1.1](https://github.com/sidis405/lakeview-php-sdk/compare/v0.1.0...v0.1.1) (2026-06-22)


### Features

* Boost-discoverable Lakeview SDK agent skill ([#853](https://github.com/sidis405/lakeview-php-sdk/issues/853)) ([#11](https://github.com/sidis405/lakeview-php-sdk/issues/11)) ([4adf9ae](https://github.com/sidis405/lakeview-php-sdk/commit/4adf9ae960cb6a9162ccf7ea6b69a2defcb2b746))
