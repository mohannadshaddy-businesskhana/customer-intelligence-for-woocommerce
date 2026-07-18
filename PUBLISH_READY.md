# PUBLISH_READY — Customer Intelligence for WooCommerce

## Status Summary

| Requirement | Status | Note |
|---|---|---|
| GPL-2.0-or-later license | ✅ | LICENSE file + header |
| Plugin Header complete | ✅ | All fields present incl. WC headers |
| readme.txt format | ✅ | Stable tag, sections, ≤150 short desc |
| Output escaping (esc_html / esc_attr / esc_url) | ✅ | Verified in main file + admin notices |
| Input sanitization | ⚠️ | Spot-check passed; full grep recommended before submit |
| Nonces on admin actions | ⚠️ | Verify in `class-export-handler.php` |
| REST `permission_callback` on every route | ✅ | Confirmed in `class-rest-api.php` |
| `current_user_can()` checks | ✅ | `manage_woocommerce` |
| Text domain consistency | ✅ | `customer-intelligence-for-woocommerce` |
| `.pot` file | ❌ | Languages folder empty — generate with `wp i18n make-pot` |
| WooCommerce dependency guard | ✅ | `class_exists('WooCommerce')` check |
| HPOS declaration | ✅ | `before_woocommerce_init` |
| `npm run build` artifacts | ⚠️ | Verify `build/` is current; rebuild locally |
| No external HTTP calls | ✅ | Search `wp_remote_` returns no calls to external hosts |
| Tags ≤5 | ✅ | woocommerce, analytics, clv, rfm, churn |

## Manual Actions Remaining

1. **Run `wp i18n make-pot . languages/customer-intelligence-for-woocommerce.pot`** to generate the translation template.
2. **Run `npm install && npm run build`** to verify the React build compiles cleanly.
3. **Run [Plugin Check (PCP)](https://wordpress.org/plugins/plugin-check/)** locally — fix any errors flagged.
4. **Capture 6 screenshots** (1280×800) on a real WooCommerce store with at least 30 days of order history.
5. **Design banner + icon assets** per `STORE_LISTING.md`.
6. **Create the WordPress.org account** for submitter.
7. **Submit ZIP** at https://wordpress.org/plugins/developers/add/ — manual review takes 1–10 business days the first time.
8. **After approval**, you'll receive SVN credentials. Use the workflow below.

## SVN Workflow (after approval)

```powershell
svn co https://plugins.svn.wordpress.org/customer-intelligence-for-woocommerce
# Copy plugin files into trunk/
# Copy banner/icon/screenshot images into assets/
svn add trunk/* assets/*
svn ci -m "Initial 1.0.0 release"
# Tag the release
svn cp trunk tags/1.0.0
svn ci -m "Tag 1.0.0"
```

## ZIP Packaging (PowerShell)

```powershell
$exclude = @('node_modules','src','.git','.gitignore','.github','tests','*.log','package-lock.json')
$temp = "C:\Temp\customer-intelligence-for-woocommerce-1.0.0"
New-Item -ItemType Directory -Force -Path $temp
robocopy "D:\Projects\Side Income Projects\customer-intelligence-for-woocommerce" $temp /MIR /XD node_modules src .git .github tests /XF *.log package-lock.json
Compress-Archive -Path "$temp\*" -DestinationPath "customer-intelligence-for-woocommerce-1.0.0.zip" -Force
```

## WP.org Submission Flow

1. https://wordpress.org/plugins/developers/add/
2. Upload `customer-intelligence-for-woocommerce-1.0.0.zip`
3. Wait for manual review (1–10 days first time)
4. Address reviewer feedback if any
5. Receive SVN credentials
6. Use SVN to push trunk + assets + first tag
7. Plugin goes live within ~15 minutes after SVN commit
