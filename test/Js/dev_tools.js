// this remove data from the web storage and reset back from the start
function reset() {
  localStorage.removeItem("pomo_users_v1");
  localStorage.removeItem("pomo_data_v1");
  console.log("test");
}
// testing and faking data timer or work focus
function add_data() {
  localStorage.setItem();
}
//reads data from the browser localstorage database
function read(){
  const x = document.getElementById("read_database");

if (typeof(Storage) !== "undefined") {
  // Retrieve
  x.innerHTML = localStorage.getItem("pomo_users_v1");
 }
}