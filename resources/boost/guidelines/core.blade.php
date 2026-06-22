@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# Lakeview SDK

Use the `Lakeview` facade (or injected `Lakeview\Sdk\Lakeview`) — never construct a `LakeviewConnector` directly. The service provider wires the token, base URL, and retry posture from config.

Catch typed exceptions from `Lakeview\Sdk\Exceptions\` by class (e.g. `RateLimitedException`), not by inspecting `$e->errorCode` as a string. Use `LakeviewRequestException` as the catch-all base only when you genuinely need to handle any API error uniformly.

Run `Lakeview::uploads()->preview($filePath)` before large uploads and check `$envelope->verdict` before calling `start()`. A `denied` verdict means the upload will fail at the quota gate — fail fast before transferring bytes.

For async mutations (`reprocess`, `retryFailed`, `replaceSource`, `imports()->start()`), always drive the returned `OperationData` to completion with `Lakeview::operations()->wait($id)` before treating the action as done.
