 



 String.prototype.replaceAll = function(find, replace) {
  var str = this;
  return str.replace(new RegExp(find.replace(/([.*+?^=!:${}()|\[\]\/\\])/g, "\\$1"), 'g'), replace)};




 function debugLog(message) {
  if (!conf.is_release) {
    if (arguments[0]) {
        console.log(arguments[0])}
  }
}

 function onError(error) {
  debugLog(`Error: ${error}`)}

 function clone(toClone) {
  return JSON.parse(JSON.stringify(toClone))}

 function wait(millisec) {
  var curr = (new Date()).getTime();
  var start = curr;
  while (start+millisec > curr) {
    curr = (new Date()).getTime()}
}
