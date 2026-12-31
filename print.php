<?php 
$nocheck=TRUE;
require("inc/menu.php");
require("inc/html.php");
require("inc/common.php");

$config=getconfig();

$output="";
$nav="";
$direction="";
$ownedby="";
$genre="";
$filter=array();
$url="";

$fields="u.fname, m.title, m.reldate, m.rating, m.runtime, ml.album, ml.page, ml.sleeve ";
$from="movie m inner join user u on m.userid = u.id left join movie_location ml on ml.movieid = m.id";
$where="1=1";
$orderby="m.title";

if (!saneempty($_GET["userid"] ?? "")) {
	$ownedby=db_result(doquery("select concat(fname, \" \", lname) from user where id = ".intval($_GET["userid"])),0);
	$filter[]="<B>Owner:</B> ".$ownedby;
	$where.=" and m.userid = ".intval($_GET["userid"]);
}
if (!saneempty($_GET["genreid"] ?? "")) {
	$genre=db_result(doquery("select name from genre where id = ".intval($_GET["genreid"])),0);
	$filter[]="<B>Genre:</B> ".$genre;
	$where.=" and find_in_set(".intval($_GET["genreid"]).",m.genreid)";
}
if (!saneempty($_GET["year"] ?? "")) {
	$filter[]="<B>Released year:</B> ".intval($_GET["year"]);
	$where.=" and m.reldate = ".intval($_GET["year"]);
}
if (!saneempty($_GET["region"] ?? "")) {
	$filter[]="<B>Region:</B> ".intval($_GET["region"]);
	$where.=" and m.region = ".intval($_GET["region"]);
	if (saneempty($_GET["media"] ?? "")) {
		$filter[]="<B>Media:</B> DVD";
		$where.=" and m.mediaid = 1";
	}
}
if (!saneempty($_GET["media"] ?? "")) {
	$medianame=db_result(doquery("select name from media where id = ".intval($_GET["media"])),0);
	$filter[]="<B>Media:</B> ".$medianame;
	$where.=" and m.mediaid = ".intval($_GET["media"]);
}
if (isset($_GET["s"]) && is_string($_GET["s"]) && trim($_GET["s"]) !== "") {
	$searchText = trim($_GET["s"]);
	$filter[] = "<B>Search for:</B> ".htmlspecialchars($searchText, ENT_QUOTES | ENT_SUBSTITUTE);
	// Match every literal keyword, including short words such as WALL-E's E.
	$terms = preg_split('/[\\s-]+/', $searchText, -1, PREG_SPLIT_NO_EMPTY);
	if (!$terms) $terms = array($searchText);
	foreach (array_unique($terms) as $term) {
		$where .= " and locate(lower('".greatescape($term)."'), lower(m.title)) > 0";
	}
}

if (!saneempty($filter)) {
	$output.=table(tr(td("Filters in effect:<BR />\n".implode("; ",$filter))),0,1,0,"","filters");
}

$query="select ".$fields." from ".$from." where ".$where." order by ".$orderby;

// $output.=$query."<BR /><BR />";

$result=doquery($query);

if (mysqli_num_rows($result)==0) {
	$output.="No Movies found";
} else {

	$numrows=mysqli_num_rows($result);

	while ($row=mysqli_fetch_assoc($result)) {
	        if(is_numeric($row["title"][0]))
	                $cmp='0-9';
	        else
	                $cmp=$row["title"][0];
	        if(strtoupper($cmp)!=strtoupper($lastchar))
	        {
			$rows.=tr(td("","100%","","","","5"));
	                $rows.=tr(td("<B>".strtoupper($cmp)."</B>","100%","letter","","","5"));
	                $lastchar=$cmp;
	        }

		$cells=td(htmlspecialchars($row["title"]));
		$cells.=td($row["reldate"]);
		$cells.=td($row["runtime"]." mins");

		$location="";
		if ($row["album"]!==NULL && $row["page"]!==NULL && $row["sleeve"]!==NULL) {
			$location="A".intval($row["album"])." / P".intval($row["page"])." / S".intval($row["sleeve"]);
		}
		$cells.=td($location);

		$rating="";
		for ($i=0;$i<$row["rating"];$i++) {
			$rating.="*";
		}

		$cells.=td($rating);

		$rows.=tr($cells);
	}

	$output.=table($rows,0,2,2,"100%");

	$output.="<BR /><BR />\n";
	$output.="Total number of Movies: ".$numrows;
}

require("inc/pheader.php");
echo $output;
require("inc/pfooter.php");

?>
