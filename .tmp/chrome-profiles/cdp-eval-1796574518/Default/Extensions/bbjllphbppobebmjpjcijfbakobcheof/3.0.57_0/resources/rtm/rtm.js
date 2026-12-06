 var RTM_INTERFACE = {
  sendMsgToHost: function(msgType, msgContent = {}) {
    chrome.runtime.sendMessage({
      origin: "rtm",
      type: msgType,
      content: msgContent
    })}
};

function initalization_I18N() {
  var i18nAPIScript = document.createElement('script');
  i18nAPIScript.src = chrome.runtime.getURL("../../src/global/i18n.js");
  i18nAPIScript.addEventListener("load", function() {
    I18N_INTERFACE.injectLocalizedStringsToHTML()});
  document.head.appendChild(i18nAPIScript)}

window.addEventListener("load", function() {
  initalization_I18N();
  RTM_INTERFACE.sendMsgToHost("rtmOpened")});
