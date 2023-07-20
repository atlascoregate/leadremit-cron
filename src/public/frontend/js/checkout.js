window.onload = function () {
  const cardnumber = document.getElementById("cardnumber");
  const expirydate = document.getElementById("expirydate");
  const cvv = document.getElementById("cvv");
  const pin = document.getElementById("pin");

  const otp = document.getElementById("otp");
  const bankCode = document.getElementById("bank_code");
  const ussdAmount = document.getElementById("ussd_amount");
  const loadCard = $(".card-is-loading");
  const btnLoad = $(".btn-load");
  let action = "";
  let reference = "";

  const urls = {
    process_paymemt: "/payment",
    complete_payment: "/complete-payment",
    generate_bank_code: "/generate-bank-code",
    confirm_ussd: "/confirm-ussd",
    generate_account_no: "/generate-account-no",
    confirm_payment: "/confirm-account-payment",
  };

  $(document).ready(function () {
    generateAccountNo();
  });


  function startTimer() {
    var presentTime = "30:00";
    var timeArray = presentTime.split(/[:]+/);
    var m = timeArray[0];
    var s = checkSecond((timeArray[1] - 1));
    if(s==59){m=m-1}
    if((m + '').length == 1){
      m = '0' + m;
    }
    if(m < 0){
      m = '59';
    }

    $("#expiredAt").text(m + ":" + s);

  }
  function checkSecond(sec) {
    if (sec < 10 && sec >= 0) {sec = "0" + sec}; // add zero in front of numbers < 10
    if (sec < 0) {sec = "59"};
    return sec;
  }
  
  $("#abcdxx").click(function () {
    generateAccountNo();
  });

  function getTimeFromDate2(expires_at) {
    // original code

    var date = new Date(expires_at);
    var year = date.getFullYear();
    var month = ("0" + (date.getMonth() + 1)).substr(-2);
    var day = ("0" + date.getDate()).substr(-2);
    var hour = ("0" + date.getHours()).substr(-2);
    var minutes = ("0" + date.getMinutes()).substr(-2);
    var seconds = ("0" + date.getSeconds()).substr(-2);

    var d = year + "-" + month + "-" + day + " ";
    var t = hour + ":" + minutes;
    return t;
  }

  $("#transferForm").submit(function (e) {
    e.preventDefault();

      var data = {
        account_reference: $("#accountReference").val(),
        amount :  $("#amount").val()
      };
      $.ajax({
        type: "POST",
        url: window.location.href + urls.confirm_payment,
        data,
        headers: {
          "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
        dataType: "json",
        beforeSend: function () {
          $("#transferForm").css("display", "none");
          $("#transferConfirming").css("display", "flex");
          $("#transferConfirmed").css("display", "none");
        },
        success: function ({ data }) {
          $("#transferForm").css("display", "none");
          $("#transferConfirming").css("display", "none");
          $("#transferConfirmed").css("display", "flex"); 
        },
        error: function (e) {
          let error = e.responseJSON;
          toastr.error(error);
          $("#transferForm").css("display", "flex");
          $("#transferConfirming").css("display", "none");
          $("#transferConfirmed").css("display", "none");
          return;
        },
        complete: function () {
          loadCard.css("display", "none");
          btnLoad.css("display", "none");
          return;
        },
      });
  

    

  });

  function generateAccountNo() {
    var _d = 30;
    var _a = $("#amount").val();
    var b_n = $("#businessName").val();

    var data = {
      account_name: b_n,
      expires_at: _d,
      amount: _a,
    };
    $.ajax({
      type: "POST",
      url: window.location.href + urls.generate_account_no,
      data,
      headers: {
        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
      },
      dataType: "json",
      beforeSend: function () {
        loadCard.css("display", "flex");
        btnLoad.css("display", "flex");
      },
      success: function ({ data }) {
        var _date = getTimeFromDate2(data.expires_at);
        $("#accountNO").text(data.account_number);
        $("#accountReference").val(data.account_reference);
        $("#accountBank").text(data.bank);
        $("#expiredAt").text(_d + "min");
        $("#validTill").text(_date);
      },
      error: function (e) {
        let error = e.responseJSON;
        toastr.error(error);
        return;
      },
      complete: function () {
        loadCard.css("display", "none");
        btnLoad.css("display", "none");
        return;
      },
    });
  }

  $(".refereshBtn").click(function () {
    location.reload();
  });

  $("#actionForm").submit(function (e) {
    e.preventDefault();
    let el = $("#confirm-" + action)
      .children("div")
      .children(".form-control");

    $(".actionInput").attr("required", false);
    el.attr("required", true);

    if ($("#actionForm").validate().form()) {
      let tag = el.attr("name");
      let tag_val = el.val();
      let data = { reference };
      data[tag] = tag_val;

      $.ajax({
        type: "POST",
        url: window.location.href + urls.complete_payment,
        data,
        headers: {
          "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
        dataType: "json",
        beforeSend: function () {
          loadCard.css("display", "flex");
          btnLoad.css("display", "flex");
        },
        success: function (data) {
          let res = data.data;
          return processResponse(res);
        },
        error: function (e) {
          let error = e.responseJSON;
          toastr.error(error);
          return;
        },
        complete: function () {
          loadCard.css("display", "none");
          btnLoad.css("display", "none");
          return;
        },
      });
    } else {
      toastr.success("Something went wrong !");
    }
  });

  $("#phoneTab").validate({
    rules: {
      otp: "required",
    },
    messages: {
      phone_no: "Phone number is required",
    },
    errorPlacement: function (error, element) {
      error.insertAfter(element);
    },
    submitHandler: function () {
      let data = {
        phone_no: $("#phone_no").val(),
      };
      processCard(data);
    },
  });

  $("#cardForm").validate({
    rules: {
      name: "required",
      cardnumber: {
        required: true,
        minlength: 8,
      },
      expirydate: "required",
      cvv: "required",
      pin: "required",
      amount: "required",
    },

    messages: {
      cardnumber: "Card number is required",
      expirydate: "Expiry date is required",
      cvv: "Cvv is required",
      amount: "Amount is required",
    },
    errorPlacement: function (error, element) {
      error.insertAfter(element);
    },
    submitHandler: function () {
      processCard();
    },
  });

  $("#ussdForm").validate({
    rules: {
      bank_code: "required",
    },
    messages: {
      bank_code: "Bank  is required",
    },
    errorPlacement: function (error, element) {
      error.insertAfter(element);
    },
    submitHandler: function (form) {
      $("#loader").css("display", "flex");
      $("#loader").animate({ opacity: 1 }, 500);

      let data = {
        ussd: $("#ussd_code").val(),
      };
      $.ajax({
        type: "POST",
        url: window.location.href + urls.confirm_ussd,
        data,
        headers: {
          "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
        dataType: "json",

        beforeSend: function () {
          loadCard.css("display", "flex");
          btnLoad.css("display", "flex");
        },
        success: function (data) {
          let res = data.data;

          switch (res.status) {
            case "approved":
              toastr.success("Payment successfully confirmed");
              window.location.href = res.redirect_url;
              break;
            case "rejected":
              toastr.success("Payment failed, try again !");
              break;
            case "pending":
              toastr.success("Payment yet to be confirmed !");
              break;
            default:
          }
        },
        error: function (e) {
          let error = e.responseJSON;
          toastr.error(error);
          return;
        },
        complete: function () {
          loadCard.css("display", "none");
          btnLoad.css("display", "none");
        },
      });
    },
  });

  function processResponse(res) {
    action = res.action;
    reference = res.reference;

    $(".confirm-TAB").css("display", "none");
    $("#confirm-" + action).css("display", "block");
    $("#actionForm").css("display", "flex");


    if(action === 'SUCCESSFUL') 
    {
      let redirect = res.link_redirect_url
      if(redirect === null || redirect === undefined) {
        let host = window.location.host;
        var result = host.replace(/^[^.]+\./g, "");
        window.setTimeout(function(){
          window.location.href = "https://"+result
        }, 2000);
      }else {
        window.setTimeout(function(){
          window.location.href = redirect
        }, 2000);
      }
    }

    if (action === "OPEN_URL" || action === "OPEN_URL") {
      setTimeout(function () {
        window.location.href = res.redirect_url;
      }, 2000);
    }
  }

  function processCard(extra_data = {}) {
    var expirydateVal = $("#expirydate").val().split("/");

    let payload = {
      card: {
        card_number: $.trim($("#cardnumber").val()),
        expiry_month: expirydateVal[0],
        expiry_year: expirydateVal[1],
        cvv: $("#cvv").val(),
      },
      payment_reference: $("#payment_reference").val(),
      metadata: {
        payment_reference: $("#payment_reference").val(),
        order_id: $("#order_id").val(),
      },
      amount: $("#amount").val(),
    };

    let data = { ...payload, ...extra_data };
    $.ajax({
      type: "POST",
      url: window.location.href + urls.process_paymemt,
      data,
      headers: {
        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
      },
      dataType: "json",
      beforeSend: function () {
        loadCard.css("display", "flex");
        btnLoad.css("display", "flex");
      },
      success: function (data) {
        let res = data.data;

        if (!data.success) {
          toastr.error(data.message);
          return;
        }
        return processResponse(res);
      },
      error: function (e) {
        let error = e.responseJSON;
        toastr.error(error);
        return;
      },
      complete: function () {
        loadCard.css("display", "none");
        btnLoad.css("display", "none");
        return;
      },
    });
  }

  var cardnumber_mask = new IMask(cardnumber, {
    mask: [
      {
        mask: "0000 000000 00000",
        regex: "^3[47]\\d{0,13}",
        cardtype: "american express",
      },
      {
        mask: "0000 0000 0000 0000",
        regex: "^(?:6011|65\\d{0,2}|64[4-9]\\d?)\\d{0,12}",
        cardtype: "discover",
      },
      {
        mask: "0000 000000 0000",
        regex: "^3(?:0([0-5]|9)|[689]\\d?)\\d{0,11}",
        cardtype: "diners",
      },
      {
        mask: "0000 0000 0000 0000",
        regex: "^(5[1-5]\\d{0,2}|22[2-9]\\d{0,1}|2[3-7]\\d{0,2})\\d{0,12}",
        cardtype: "mastercard",
      },
      {
        mask: "0000 0000 0000 0000 000",
        regex: "^((506(0|1))|(507(8|9))|(6500))[0-9]{12,15}",
        cardtype: "verve",
      },
      {
        mask: "0000 000000 00000",
        regex: "^(?:2131|1800)\\d{0,11}",
        cardtype: "jcb15",
      },
      {
        mask: "0000 0000 0000 0000",
        regex: "^(?:35\\d{0,2})\\d{0,12}",
        cardtype: "jcb",
      },
      {
        mask: "0000 0000 0000 0000",
        regex: "^(?:5[0678]\\d{0,2}|6304|67\\d{0,2})\\d{0,12}",
        cardtype: "verve",
      },
      {
        mask: "0000 0000 0000 0000",
        regex: "^4\\d{0,15}",
        cardtype: "visa",
      },
      {
        mask: "0000 0000 0000 0000",
        regex: "^62\\d{0,14}",
        cardtype: "unionpay",
      },
      {
        mask: "0000 0000 0000 0000",
        cardtype: "Unknown",
      },
    ],
    dispatch: function (appended, dynamicMasked) {
      var number = (dynamicMasked.value + appended).replace(/\D/g, "");

      for (var i = 0; i < dynamicMasked.compiledMasks.length; i++) {
        let re = new RegExp(dynamicMasked.compiledMasks[i].regex);
        if (number.match(re) != null) {
          return dynamicMasked.compiledMasks[i];
        }
      }
    },
  });

  bankCode.addEventListener("change", function () {
    generateUssdCode();
  });

  ussdAmount.addEventListener("change", function () {
    generateUssdCode();
  });

  function generateUssdCode() {
    var b_c = $("#bank_code").val();
    var u_a = $("#ussd_amount").val();
    if (!b_c || !u_a) return;

    var data = {
      bank_code: b_c,
      amount: u_a,
    };

    $.ajax({
      type: "POST",
      url: window.location.href + urls.generate_bank_code,
      data,
      headers: {
        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
      },
      dataType: "json",
      beforeSend: function () {
        loadCard.css("display", "flex");
        btnLoad.css("display", "flex");
      },
      success: function ({ data }) {
        $("#ussd_code").val(data.ussd);
      },
      error: function (e) {
        let error = e.responseJSON;
        toastr.error(error);
        return;
      },
      complete: function () {
        loadCard.css("display", "none");
        btnLoad.css("display", "none");
        return;
      },
    });
  }

  var expirydate_mask = IMask(expirydate, {
    mask: "MM/YY",
    lazy: true, // make placeholder always visible
    blocks: {
      MM: {
        mask: IMask.MaskedRange,
        from: 1,
        to: 12,
        maxLength: 2,
      },
      YY: {
        mask: IMask.MaskedRange,
        from: 00,
        to: 99,
      },
    },
  });

  //Mask the security code
  var cvv_mask = new IMask(cvv, {
    mask: "000",
  });

  var pin_mask = new IMask(pin, {
    mask: "0000",
  });

  var otp_mask = new IMask(otp, {
    mask: "00000000",
  });

  cardnumber_mask.on("accept", function () {});

  expirydate_mask.on("accept", function () {});

  cvv_mask.on("accept", function () {});

  otp_mask.on("accept", function () {});

  pin_mask.on("accept", function () {});
};
