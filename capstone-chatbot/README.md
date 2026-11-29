# Capstone Chatbot (WordPress plugin)

A chat page for logged-in users, connected to a hosted Llama model. It works
with OpenAI-compatible services such as OpenRouter.

## Install

1. WordPress admin > Plugins > Add New > Upload Plugin > `capstone-chatbot.zip` > Activate.
2. Settings > Capstone Chatbot: enter the API address, model ID and API key.
3. Pages > Add New: call it "CASSIA Assistant", set its URL slug to `assistant`, and add a Shortcode block with `[capstone_chatbot]`. Publish. InfinityFree blocks addresses containing "chat" (403 error).
4. W3 Total Cache > Page Cache: never cache the chat page, then purge all caches.

Never put the API key in GitHub, in the page, or in JavaScript. To keep it out
of the database, add this to `wp-config.php` instead of using the settings page:

```php
define( 'CAPSTONE_CHATBOT_API_KEY', 'your-key' );
```

## How it works

| File | Job |
|---|---|
| `includes/chat.php` | Chat page, login check, sends messages to the model |
| `includes/sessions.php` | Logs users out after 30 minutes without activity |
| `includes/settings.php` | Settings screen |
| `assets/` | Chat page script and styles |
| `uninstall.php` | Deletes the settings and saved key with the plugin |

The idle logout applies to the whole site, including administrators. Change
the limits at the top of `capstone-chatbot.php`.

Messages are sent to the AI service you choose. The plugin doesn't save
conversations; refreshing the page clears the chat. It has no rate limiting.

## Test checklist

- [ ] Logged out, open the chat page: you are sent to the login screen.
- [ ] Logged out, open `/wp-admin/admin-ajax.php?action=capstone_chatbot`: "Please log in" (status 401).
- [ ] Logged in as a Subscriber, send a message: the bot replies.
- [ ] Log out and open the chat page again: you are sent to login, not shown a saved copy.
- [ ] Wait over 30 minutes without using the site: the next message sends you to login.
- [ ] View the page source: the API key isn't in it.
- [ ] Enter a wrong API key: users see a plain error, administrators also see the status.
