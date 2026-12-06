function clickSettings() {
  RTM_INTERFACE.sendMsgToHost("rtmButton", {
    buttonName: "console"
  });
  close()}

document.addEventListener('DOMContentLoaded', function () {
  var settings_element = document.getElementById("settings");
    if (settings_element != null)
        settings_element.addEventListener('click', clickSettings);
  var gear_element = document.getElementById("gear");
    if (gear_element != null)
        gear_element.addEventListener('click', clickSettings)});
