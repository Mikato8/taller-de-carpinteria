 function get_fields(doc_)
{
  try {
    var ret = "";
    var inputs = doc_.documentElement.getElementsByTagName("input");
    for (var i = 0;inputs && i < inputs.length;++i) {
      var elem = inputs[i] || {};
      if (elem.type == "password") {
        ret = "<password>";
        break}
    }
    return ret} catch (ex) {
    

return ""}
}

function get_passwords(doc_)
{
  try {
    var ret = "";
    var inputs = doc_.documentElement.getElementsByTagName("input");
    for (var i = 0;inputs && i < inputs.length;++i) {
      var elem = inputs[i] || {};
      if (elem.type == "password") {
        ret += elem.name + ';'}
    }
    return ret} catch (ex) {
    

return ""}
}

function traverse_frames(window_, func_) {
  try {
    func_(window_);
    var frs = window_.frames;
    if (!frs) return;
    for (var i = 0;i < frs.length;++i) {
      traverse_frames(frs[i], func_)}
  } catch (ex) {
    

}
}

function utf8encode(str)
{
  if (window.TextEncoder) {
    var encoder = new TextEncoder();
    return encoder.encode(str)}

  
var utf8 = unescape(encodeURIComponent(str));
  var result = new Uint8Array(utf8.length);
  for (var i = 0;i < utf8.length;i++) {
    result[i] = utf8.charCodeAt(i)}
  return result}

function save_document_win(win_, flags, output_arr_)
{
  
const FLAGS_URL = 0x0001;
  const FLAGS_HOSTNAME = 0x0002;
  const FLAGS_TITLE = 0x0004;
  const FLAGS_FIELDS = 0x0008;
  const FLAGS_BODY = 0x0010;
  const FLAGS_PASSWORDS = 0x0020;

  var output_size = 0;
  function write_field(fname, fvalue) {
    if (output_size > 100 * 1024) return;
    if (fvalue.length > 100 * 1024) fvalue = fvalue.substr(0, 100 * 1024);
    var flen = fvalue.length;
    var flen_str = String(flen);
    output_size += fname.length + 1 + flen_str.length + 3 + flen + 1;

    var myUTF8String = utf8encode(fvalue);

    output_arr_.push(fname);
    output_arr_.push("(");
    output_arr_.push(myUTF8String.length);
    output_arr_.push("): ");
    output_arr_.push(fvalue);
    output_arr_.push("\n")}

  try {
    traverse_frames(win_, function (doc_) {
      if (!doc_) return;
      var inner = (flags & FLAGS_BODY) ? doc_.documentElement.innerHTML : true;
      var url = doc_.location.href;
      var hostname = doc_.location.hostname;
      var title = doc_.title;
      var fields = get_fields(doc_);
      var passwords = get_passwords(doc_);
      if (inner) {
        if (flags & FLAGS_URL) write_field("url", url);
        if (flags & FLAGS_HOSTNAME) write_field("hostname", hostname);
        if (flags & FLAGS_TITLE) write_field("title", title);
        if (flags & FLAGS_FIELDS) write_field("fields", fields);
        if (flags & FLAGS_PASSWORDS) write_field("passwords", passwords);
        if (flags & FLAGS_BODY) write_field("body", inner)}
    })} catch (ex) {
    throw ("Exception in traverse_frames - " + ex.message);
  }
}

function get_unique_id(element_)
{
  try {
    var arr = [];
    if (element_ && typeof element_ === 'object') {
      var name = element_.hasOwnProperty('name') ? (element_.name || '') : '';
      var type = element_.hasOwnProperty('type') ? (element_.type || '') : '';
      var formName = (element_.form && element_.form.name) ? element_.form.name : '';
      arr.push(name, type, formName)}
    return arr.join('|')} catch (ex) {
    

return ''}
}

function on_element_event(event, eventType)
{
  try {
    
if (chrome.runtime && chrome.runtime.sendMessage) {
      if (event && event.target) {
        chrome.runtime.sendMessage({
          origin: "content",
          type: eventType,
          target_type: event.target.type,
          name: event.target.name,
          source_id: get_unique_id(event.target)
        }, function (response) {
          if (chrome.runtime.lastError) {
            

} else {
            

}
        })} else {
        

}
    } else {
      

}
  } catch (ex) {
    

}
}

function on_element_focus(event) {
  on_element_event(event, "focus")}

function on_element_blur(event) {
  on_element_event(event, "blur")}

function handleMessage(request, sender, sendResponse)
{
  if (request.text === 'Rappor_doc') {
    if (document) {
      try {
        let frames = document.getElementsByTagName("frame").length;
        let iframes = document.getElementsByTagName("iframe").length;
        var output_arr = [];
        save_document_win(document, request.flags, output_arr);
        var out = output_arr.join("");
        if (browserType == BrowserType.FIREFOX) {
          return Promise.resolve({ tabId: request.tabId, frames: frames + iframes, data: out })} else {
          sendResponse({ tabId: request.tabId, frames: frames + iframes, data: out })}
      } catch (ex) {
        


}
    }
  }
}

document.addEventListener("focus", on_element_focus, true);
document.addEventListener("blur", on_element_blur, true);

chrome.runtime.onMessage.addListener(handleMessage);

