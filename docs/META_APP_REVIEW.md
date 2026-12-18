# Meta App setup and App Review

SocialXTRA uses a single Meta app that you own. **For personal use you do not need App Review:** as the app's admin, every permission works for the Pages and Instagram accounts you manage, even while the app is in Development mode. App Review (Advanced Access) is only needed if people without a role on your app will connect their own accounts.

## 1. Create the app

1. Go to [developers.facebook.com/apps](https://developers.facebook.com/apps) → **Create app** → type **Business**.
2. Add the product **Facebook Login for Business**. Under its **Settings**, add the Valid OAuth Redirect URI shown in SocialXTRA → App settings → Meta API (`https://YOUR-DOMAIN/accounts/callback`).
   - Under **Configurations → Create configuration**: choose **User access token**, and select the permissions `pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, `business_management`, `instagram_basic` and `instagram_content_publish`. Copy the **Configuration ID**.
3. Under **App settings → Basic**, fill in:
   - Privacy Policy URL: `https://YOUR-DOMAIN/privacy-policy`
   - Terms of Service URL: `https://YOUR-DOMAIN/terms`
   - User data deletion: choose **Data deletion callback URL** and enter `https://YOUR-DOMAIN/meta/data-deletion`
   - App icon (1024×1024), category and contact email
4. Copy the **App ID**, **App secret** and **Configuration ID** into **SocialXTRA → App settings → Meta API**, then go to **Accounts → Connect with Facebook**.
5. Business Verification in Meta Business Manager is only needed for Advanced Access (other people's accounts) and for Ads.

The data deletion callback verifies Meta's `signed_request` with your app secret, deletes that Facebook login and every account imported through it, and returns the status URL and confirmation code that Meta expects.

## 2. Permissions by feature

| Feature | Permissions | App Review | Phase |
|---|---|---|---|
| Connect Pages and Instagram accounts | `pages_show_list`, `business_management`, `instagram_basic` | Required | 2 |
| Facebook Page publishing | `pages_manage_posts`, `pages_read_engagement` | Required | 2 |
| Instagram publishing (feed, Reels, carousels, Stories) | `instagram_basic`, `instagram_content_publish` | Required | 2 |
| Messenger inbox and auto-replies | `pages_messaging`, `pages_manage_metadata` | Required | 4 |
| Instagram DM inbox and auto-replies | `instagram_manage_messages`, `pages_manage_metadata` | Required | 4 |
| Comment replies, moderation, comment-to-DM | `pages_manage_engagement`, `pages_read_user_content`, `instagram_manage_comments` | Required | 4 |
| Insights and analytics | `read_insights`, `instagram_manage_insights` | Required | 6 |
| Competitor benchmarks (Business Discovery) | `instagram_basic` | Required | 8 |
| Meta Ads and Click-to-WhatsApp ads | `ads_read`, `ads_management` + Business Verification | Required | 8 |
| WhatsApp follow-ups | `whatsapp_business_messaging`, `whatsapp_business_management` | Required | 8 |

The source of truth is `config/meta.php`.

## 3. Platform rules the product enforces

- **Messaging window:** free-form replies only within 24 hours of the customer's last message. Human agents can use the `HUMAN_AGENT` tag for up to 7 days.
- **Comment-to-DM:** sent through the Private Replies API. Only one private reply per comment, within 7 days of the comment.
- **Instagram publishing limit:** 100 API-published posts per account in any 24 hours.
- **WhatsApp:** after the 24-hour window, only pre-approved template messages can be sent.
- **No personal profiles:** Facebook publishing works only for Pages.
- **Not supported:** fake followers, likes or views; automated liking or following; scraping; unsolicited bulk messages.

## 4. Submitting for review

For each permission, Meta asks for:

1. A description of how the permission is used. Base it on the feature labels in `config/meta.php`.
2. A screencast showing the full flow: sign in to SocialXTRA, connect accounts with Facebook Login, then use the feature.
3. Test credentials for a SocialXTRA account that reviewers can sign in with.

Submit after Phase 2 (publishing) is deployed, because reviewers need to see the feature working. Request only the permissions for features that are live. Asking for unused permissions is a common reason for rejection.
