 




function CustomizedEvent(eventDef) {

  
var self = this;



  
 var event = eventDef;

   var status = {
    isActive: true,
    wasFired: 0
  };


  
 this.wasFired = function() {
    return status.wasFired};

   this.isActive = function() {
    return status.isActive};

   this.deactivate = function() {
    if (!status.isActive) {
      return}

    if (event.deactivator) {
      event.deactivator()}

    status.isActive = false;
    event.callback = null;
    event.deactivator = null};

   this.setDeactivator = function(deactivationCB) {
    if (!status.isActive) {
      return}

    event.deactivator = deactivationCB};

   this.send = function(argsArr = []) {
    if (!status.isActive) {
      return}

    myLog("Dispatched: " + JSON.stringify({event: event, callbackArgs: argsArr}));

    if (!event.callback) {
      myLog("No callback! (wasFired == " + status.wasFired + ")");
      return}

    if (!argsArr) {
      argsArr = []}

    event.callback.apply(this, argsArr);
    status.wasFired++;

    

if (event.isSingleFire && status.wasFired > 0) {
      status.isActive = false;
      event.callback = null;
      event.deactivator = null}
  };

   this.setCallback = function(callback) {
    if (!status.isActive) {
      return}

    if (callback) {
      event.callback = callback}
  };



  
 function myLog(msg) {
    debugLog("CustomizedEvent::" + event.displayName + ":" + msg)}

}
