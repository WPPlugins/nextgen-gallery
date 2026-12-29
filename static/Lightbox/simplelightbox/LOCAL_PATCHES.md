# SimpleLightbox: local patches

`simple-lightbox.js` in this directory is the vendored SimpleLightbox **2.1.5** by André Rinas
(MIT, https://github.com/andreknieriem/simplelightbox), with **seven local commits** that upstream
does not have. It is the free plugin's default lightbox: `src/Display/LightboxManager.php`
enqueues this unminified file directly and no build step regenerates it, so the patched file is
what ships.

This record lives in its own file on purpose. A vendor upgrade replaces `simple-lightbox.js`
whole, header comment included (the 2.1.5 upgrade, `688be6f3`, was one hunk over the entire
file), so a note inside the vendored file is lost by exactly the event it warns about.

**Upstream does not carry these fixes.** Checked against `simplelightbox@2.14.3`
(`package/src/simple-lightbox.js` from the npm tarball): every defect below is still present
there. Re-apply them on every upgrade.

## Guard test

`tests/Integration/SimpleLightboxLocalPatchesTest.php` (Pest, runs in CI) checks the vendored
file for each patch below and fails with the patch's commit and issue when one is missing. A
clean upstream copy (2.1.5 or 2.14.3) fails it.

The checks look for what each patch guarantees, not for exact lines, so a faithful re-application
in a newer upstream version passes. If an upgrade re-implements a patch in a different shape,
update that patch's check in the same commit and say why in the commit message. Never delete a
check to make the suite pass.

## The patches

Commits are listed oldest first. The first five come from PR #1077 (issue #1075), the last two
from PR #1189 (issue #1188, CVE-2026-116550).

### 1. `99fdb601`: close is allowed while opening or navigating (#1077, #1075)

- **What it changes:** `close()` refuses only when already closing, destroyed, or when nothing
  is on screen (it no longer bails on `isAnimating`, and it lands during the first image's
  download). Animation callbacks bail once the lightbox is closed. Escape delegates to `close()`
  instead of blanking a possibly null `currentImage`. Wrapper and overlay removal tolerate
  detached nodes. `destroy()` tears down synchronously and sets `isDestroyed`.
- **Why upstream does not cover it:** 2.14.3 still has
  `if (!this.isOpen || this.isAnimating || this.isClosing) { return false; }` in `close()`
  (`src/simple-lightbox.js:438`), the cause of #1075, and still calls
  `document.body.removeChild(this.domNodes.wrapper)` unguarded, which throws on a double
  removal and strands `isClosing`.
- **Re-verify:** that guard is gone from `close()`; `isDestroyed` exists; every wrapper and
  overlay removal checks `parentNode` first. Click Close, or press Escape, while the next image
  is loading: the overlay goes away and the page scrolls.

### 2. `3655b489`: fade loops terminate, close teardown is guaranteed (#1077, #1075)

- **What it changes:** `fadeIn()` / `fadeOut()` track progress in a local variable instead of
  re-reading `elements[0].style.opacity` each frame. The close teardown (`complete`) runs at most
  once and is also driven by a timer, so a paused animation frame (a backgrounded tab) cannot
  stall it. `close()` fades this instance's own `domNodes`, not a document-wide `.sl-*` sweep.
  The page lock goes through `lockPage()` / `unlockPage()` and is owned, not restored
  unconditionally. State is reset before the teardown runs.
- **Why upstream does not cover it:** 2.14.3 still re-reads shared opacity
  (`let currentOpacity = parseFloat(elements[0].style.opacity);`, `:1390` and `:1423`), so two
  concurrent fades deadlock and strand `isClosing`; still fades
  `document.querySelectorAll('.sl-image img, .sl-close, ...')`, which hits other plugins'
  lightboxes built on this same library; and still restores the scroll lock unconditionally.
- **Re-verify:** no fade loop parses `elements[0].style.opacity`; `close()` builds its fade list
  from `this.domNodes`; a `completed` flag and a `setTimeout(complete, ...)` exist in `close()`.

### 3. `81e9b9f2`: `fadeToken` lets a newer open or close abandon an in-flight fade (#1077, #1075)

- **What it changes:** both fade loops capture the instance's `fadeToken` and stop writing to
  their nodes once it moves. `close()` and `openImage()` bump it, so a fade resumed after a
  background tab returns cannot hide the chrome of a lightbox reopened since.
- **Why upstream does not cover it:** 2.14.3 has no way to cancel a running fade.
- **Re-verify:** `fadeToken` is declared, bumped in `close()` and `openImage()`, and checked by
  both fade loops.

### 4. `d2869b60`: restore only the page state this lightbox applied (#1077, #1075)

- **What it changes:** `lockPage()` records what `toggleScrollbar('hide')` actually did
  (`scrollLocked = globalScrollbarWidth > 0`) and `htmlClassApplied`, and `unlockPage()` restores
  each only if it was applied. The safety-net timer is armed **before** `fadeOut()`, whose first
  frame runs synchronously. The `adjustImage()` load and error handlers compare the `fadeToken`
  captured when they were attached (`openToken`), so a previous open's late download cannot
  paint onto the current one.
- **Why upstream does not cover it:** 2.14.3 has no lock ownership at all, so on
  overlay-scrollbar platforms (macOS, iOS, Android) closing a NextGEN lightbox can strip
  `hidden-scroll` from under another plugin's open lightbox.
- **Re-verify:** `scrollLocked` is set from the measured width; `unlockPage()` checks
  `scrollLocked`; `setTimeout(complete, ...)` comes before `fadeOut(fadeTargets, ...)`; the
  `adjustImage()` handlers check `openToken`.

### 5. `02c73aa8`: `lockPage()` is idempotent (#1077, #1075)

- **What it changes:** a second `openImage()` on an open instance (Enter on the still-focused
  thumbnail) skips the scroll branch while `scrollLocked` is set and the html-class branch while
  `htmlClassApplied` is. Re-measuring there returned 0 behind `overflow: hidden`, cleared
  `scrollLocked` with the class still on, and left the page unscrollable until a reload.
- **Why upstream does not cover it:** depends on the ownership state from patch 4, which upstream
  does not have.
- **Re-verify:** `lockPage()` gates on `!scrollLocked` and `!htmlClassApplied`. Open an image,
  press Enter on the focused thumbnail, close: the page scrolls.

### 6. `20868fb0`: captions are text unless the caller vouches for them (#1189, #1188, CVE-2026-116550)

- **What it changes:** `setCaption()` writes the caption with `textContent` unless the caption
  option is (or returns, for the caption's source element) `true`; only then is it written with
  `innerHTML`. With a global lightbox context, any `a > img` on the page joins the selector,
  including a comment link, and `getAttribute('title')` returns the entity-decoded title, so
  `innerHTML` used to run `&lt;img onerror=...&gt;` from a comment as live markup (stored XSS).
- **Why upstream does not cover it:** 2.14.3 writes captions with `innerHTML` for every element
  unless the global boolean `captionHTML` is false (`src/simple-lightbox.js:1222`). There is no
  per-element gate.
- **Re-verify:** the only `innerHTML = captionText` in `setCaption()` sits behind
  `captionHTML === true`, and the other branch uses `textContent`. On a page with a global
  lightbox context, a comment link titled `<img src=x onerror=alert(1)>` shows that text in the
  caption and runs nothing. `actions/tests/imagely/e2e/lite/simpleLightboxCaptionE2e.test.ts`
  (envira-dev) drives exactly that, and also checks that a NextGEN caption keeps its markup.

### 7. `fc5171df`: the option is named `nggCaptionHTML` (#1189, #1188, CVE-2026-116550)

- **What it changes:** renames the option from patch 6 so it cannot collide with upstream's
  option of the same name, and adds the CVE part of the header note in `simple-lightbox.js`.
- **Warning, kept word for word from the vendored header:** Upstream 2.10+ has its own boolean
  captionHTML option; do not map nggCaptionHTML onto it, since a function there is truthy and
  would parse every caption as HTML again.
- **Why upstream does not cover it:** NextGEN-specific. The per-element gate stays local
  whatever upstream does.
- **Re-verify:** `nggCaptionHTML` is in the defaults and read in `setCaption()`, and
  `nextgen_simple_lightbox_init.js` passes `nggCaptionHTML: isNextgenLink` (only
  `.ngg-simplelightbox` links, whose captions `sanitizeCaptions()` has already cleaned, may hold
  markup).

## Upstream defaults NextGEN relies on

Not a patch, but an upgrade can break it the same silent way. `sanitizeCaptions()` in
`nextgen_simple_lightbox_init.js` (CVE-2024-5878, #482 / #488 / #493) cleans only the link's
`title` attribute. The lightbox reads the caption from there only because of the defaults
`captionType: 'attr'` and `captionsData: 'title'`, which the init does not set. 2.14.3 keeps both.
If a new version changes either, set it explicitly in the init. The guard test fails when the
effective value (the init's, else the vendored default) is anything else.

## Known upstream issue left alone

`resetHash()` calls `history.pushState()` between `isClosing = true` and the teardown, and
`pushState` can throw under Firefox / Safari rate limiting, which would strand `isClosing`.
Unreachable for NextGEN: `nextgen_simple_lightbox_init.js` passes `history: false`. Recorded in
`d2869b60`; revisit on upgrade if that option changes.

## When you upgrade (#1103)

1. Replace `simple-lightbox.js` with the new upstream build and keep this file.
2. Run `yarn pest nextgen-gallery --filter=SimpleLightboxLocalPatches` from `envira-dev/`. Every
   failing case names the patch to re-apply.
3. Re-apply each patch (`git show <commit> -- static/Lightbox/simplelightbox/simple-lightbox.js`),
   restore the header pointer to this file, and update this record with the new upstream
   version and any line references that moved.
4. From envira-dev, run both lightbox specs:
   - `yarn e2e tests/imagely/e2e/lite/simpleLightboxCloseE2e.test.ts` must pass 8/8 (it fails 8/8
     against unpatched 2.1.5, as measured in #1102).
   - `yarn e2e tests/imagely/e2e/lite/simpleLightboxCaptionE2e.test.ts` must pass 2/2 (the first test
     fails against the library before #1189, the second when every caption is written as text).
