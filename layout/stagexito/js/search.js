var db;
document.addEventListener("deviceready", onDeviceReady, false);
function onDeviceReady() {
    db = window.openDatabase("On4TechDB", "1.0", "On4TechDB DB", 200000);
    var current_prod_id = 0;

    //*******
    db.transaction(function (tx) {
        createProducts(tx);
    });
}

function transaction_success(tx, result) {
    //console.log(result);
}
function errorCB(tx, err) {
    alert("Error processing SQL: " + err.message);
}

function createProducts(tx) {

    var sql = "CREATE TABLE products (ID integer PRIMARY KEY AUTOINCREMENT, Ref text NOT NULL, Cabecalho text, Lang text, Texto1 text, Texto2 text, Texto3 text, Texto4 text)";
    tx.executeSql(sql);

}
function dropProducts(tx) {
    tx.executeSql("DROP TABLE products");
}

function grava_produto(id, qty, size)
{
    db.transaction(function (tx) {
        productsItemsInsertOrUpdate(tx, id, qty, size);
    });

}
function productsItemsInsertOrUpdate(tx, id, qty, size) {
    var ref = getRefByProductId(id);
    temp_tot += qty;

    var sql = "SELECT * FROM products WHERE product_id = ? AND order_id = ? AND size = ?";

    console.log(sql);

    tx.executeSql(sql, [id, current_order_id, size], function (tx, rs) {
        if (rs.rows.length) {
            var row = rs.rows.item(0);
            sql = "UPDATE products SET qty = " + qty + " WHERE id = " + row['id'];

            console.log(sql);
        }
        else {
            var preco = produtos[ref][2];
            sql = "INSERT INTO products (order_id, product_id, ref, name, qty, size, value, created_at) VALUES (" + current_order_id + ", " + id + ", '" + ref + "', '" + produtos[ref][1] + "', " + qty + ", '" + size + "', " + preco + ", DATETIME('now','localtime'))";
        }
        //console.log(sql);
        tx.executeSql(sql, [], function (tx, rs) {
        }, errorCB);

    }, errorCB);
}
