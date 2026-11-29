(function () {
  "use strict";
  var config = window.capstoneChatbot;
  if (!config) return;

  document.querySelectorAll(".capstone-chat").forEach(function (root) {
    var log = root.querySelector(".capstone-chat__log");
    var form = root.querySelector("form");
    var input = form.querySelector("input");
    var button = form.querySelector("button");
    var history = [];

    function add(text, kind) {
      var bubble = document.createElement("div");
      bubble.className = "capstone-chat__bubble capstone-chat__bubble--" + kind;
      bubble.textContent = text; // textContent, so replies can't inject HTML
      log.appendChild(bubble);
      log.scrollTop = log.scrollHeight;
      return bubble;
    }

    form.addEventListener("submit", async function (event) {
      event.preventDefault();
      var message = input.value.trim();
      if (!message || button.disabled) return;

      add(message, "user");
      input.value = "";
      button.disabled = true;
      var waiting = add("Thinking…", "waiting");

      try {
        var response = await fetch(config.ajaxUrl, {
          method: "POST",
          credentials: "same-origin",
          body: new URLSearchParams({
            action: "capstone_chatbot",
            nonce: config.nonce,
            message: message,
            history: JSON.stringify(history),
          }),
        });
        if (response.status === 401) { // logged out or idle too long
          window.location.assign(config.loginUrl);
          return;
        }
        // Free hosts sometimes answer with an HTML page instead of JSON.
        var result = await response.json().catch(function () { return null; });
        if (result && result.success) {
          add(result.data.reply, "bot");
          history.push({ role: "user", content: message }, { role: "assistant", content: result.data.reply });
          history = history.slice(-Number(config.maxHistory));
        } else {
          add((result && result.data && result.data.message) || "Something went wrong. Refresh the page and try again.", "error");
          input.value = input.value || message;
        }
      } catch (error) {
        add("Could not reach the website. Check your connection.", "error");
        input.value = input.value || message;
      } finally {
        waiting.remove();
        button.disabled = false;
        input.focus();
      }
    });
  });
})();
