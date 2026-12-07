<?php 
/* table polls ,
table poll_options

action -> status
create_by 1
update_by 1
*/
$dsn="mysql:host=localhost;charset=utf8;dbname=vote";
$pdo=new PDO($dsn,'root','');


//先取出選項的表單資料
$option_ids=$_POST['option_ids'];
$option_labels=$_POST['option_labels'];

//設定預設的問卷創建人
$_POST['created_by']=1;
$_POST['updated_by']=1;

//變更action為和資料表同名的欄位
$_POST['status']=$_POST['action'];

//移除不會使用到的陣列項目
unset($_POST['action']);
unset($_POST['option_ids'],$_POST['option_labels']);
unset($_POST['csrf_token'],$_POST['id']);

//建立新增的投票主題SQL語法
$sql_create="INSERT INTO `polls` (`".join("`,`",array_keys($_POST))."`) ";
$sql_create.=" VALUES('".join("','",$_POST)."')";

//新增投票項目
$pdo->exec($sql_create);

//撈出新增主題的id
$sql_title_id="SELECT max(`id`) FROM `polls`";
//$poll_id=$pdo->query($sql_title_id)->FetchColumn();

$poll_id=$pdo->query($sql_title_id)->FetchColumn();
//$sql_title_id="SELECT `id` FROM `polls` WHERE `title`='{$_POST['title']}'";

foreach($option_labels as $idx => $label){
    $sql_options="INSERT INTO `poll_options` (`poll_id`,`label`,`sort_order`) 
    VALUES('$poll_id','$label','$idx')";
    $pdo->exec($sql_options);
}
header("../admin/index.php");
?>
<pre>
 <?php
    //print_r($_POST); 
    //print_r($option_ids); 
    //print_r($option_labels); ?>
</pre>