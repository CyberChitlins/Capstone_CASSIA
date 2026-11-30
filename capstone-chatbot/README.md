# Capstone Chatbot (WordPress plugin)

A chat page for logged-in users, connected to a hosted Llama/gamma model. It works
with OpenAI-compatible services such as OpenRouter.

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
