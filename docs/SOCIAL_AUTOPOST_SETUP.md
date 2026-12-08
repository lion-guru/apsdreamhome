# Social Auto-Post Setup (Facebook) — owner guide

**Sawalo ke jawab pehle:**

- *"Main login kar dunga to auto-post chalega?"* — Nahi. Website ka admin login aur Facebook par post karne ki permission do alag cheezein hain. Facebook ke system ko post karne ke liye ek **permission key (access token)** chahiye hota hai, jo Facebook khud apne "app" system se deta hai. Login sirf aapko page chalane deta hai; token machine ko post karne ki ijazat deta hai.
- *"Mobile app install karne se hoga?"* — Nahi. Phone ka Facebook app sirf aapko khud manual post karne deta hai — website/machine usse post nahi bhej sakti. Auto-post sirf server-to-server (API) se hota hai.

**Kharcha:** bilkul free hai (Meta developers app free banta hai). Sirf ek baar ~15 minute ka setup hai.

## Step-by-step (ek baar, phir hamesha)

### Step 1: Facebook app banao (free)
1. Browser me `developers.facebook.com` kholo aur apne Facebook account se login karo (wahi account jo APS Dream Homes page ka admin hai).
2. Upar **My Apps → Create App** dabao.
3. Type **Business** chuno → naam `APS Marketing` likho → Create.
4. App dashboard me **Settings → Basic** me App ID aur App Secret dikhega. (Ye sirf aapke records ke liye hai; hamari website ke Social Media Settings page par App ID/Secret boxes me bhar sakte ho.)

### Step 2: Page ka access token banao
1. `developers.facebook.com/tools/explorer/` kholo.
2. Upar app dropdown me apna naya app (`APS Marketing`) chuno.
3. **"Generate Access Token"** dabao → permissions me ye jodo:
   - `pages_show_list`
   - `pages_manage_posts`
   - `pages_read_engagement`
4. Ab neeche query box me likho: `me/accounts` → Submit. Jo result aaye usme apne page **APS Dream Homes** ka `id` aur `access_token` milega. Ye token sirf ~1 ghante chalega.

### Step 3: Token ko lambe samay wala banao (expire na ho)
1. Ussi explorer me neeche **"Open in Access Token Tool"** dabao, ya ye URL browser me kholo (App Secret Step 1 wala hai):
   `https://graph.facebook.com/v21.0/oauth/access_token?grant_type=fb_exchange_token&client_id=APP_ID&client_secret=APP_SECRET&fb_exchange_token=SHORT_TOKEN`
2. Yahan se **60 din wala** token milega. Phir dobara `me/accounts` query karo — is baar jo page token milega woh **kabhi expire nahi hota** (jab tak aap page admin ho aur app rakhega). **Yahi wala token website me daalna hai.**

### Step 4: Website me paste karo (ek baar)
1. Admin panel → **Social Media → Settings** kholo.
2. **Facebook Page ID** me Step 2 wala page id daalo.
3. **Facebook Page Access Token** me Step 3 wala lamba token daalo.
4. **Save Settings** dabao.

### Step 5: Test karo
1. **Social Content Queue** page kholo.
2. Kisi draft ko **Approve & Schedule** karo.
3. **Publish now** dabao → post seedha Facebook page par live ho jayega, aur yahan uska link aa jayega.

## Suraksha dhyaan dein
- Page token ek **password jaisa** hai — kisi ko mat bhejo, screenshot share mat karo.
- Agar kabhi lage token leak ho gaya: Graph API Explorer me app ka token revoke karke naya bana lo, bas website me naya paste kar dena hoga.
- Token hamari website ke database me store hota hai (Social Media Settings). Server env
  `META_FB_PAGE_ID` + `META_ACCESS_TOKEN` set ho to wahi pehle istemal hota hai (settings uske baad fallback hai).

## Instagram aur YouTube ke baare me sach
- **Instagram auto-post** ke liye account ko Business/Creator banana hota hai, Facebook page se link karna hota hai, aur photo ke saath 2-step upload process hota hai. Abhi Instagram posts **manual** hi sahi rahenge (queue se content ready milta hai, aap copy karke laga sakte ho). Jab chahiye to bata dena — wiring kar dunga, lekin usse pehle account ko Business me badalna hoga.
- **YouTube upload** ke liye Google ka OAuth app + verification lagta hai. Abhi manual upload hi sahi hai; channel par video daalne ke liye queue wala script kaam aayega.

## Sirf Facebook manual post ka tarika (bina token ke bhi)
Agar token na bhi ho, process chalta rahega: AI draft banayega → aap approve karoge → aap khud Facebook app/website par post karke link yahan "Mark posted" me paste kar denge. Record aur hisaab-kitab poora rahega.
