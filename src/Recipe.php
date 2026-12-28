<?php


namespace Bcsapi;


class Recipe extends BaseApi
{

  // Define Levels of recipe path
  // Lists\Courses\2019\12 Week September 2019\Week 4\Tuesday\PM
  //   1      2      3            4               5      6     7
   const PATHINDEX_ROOT = 1;
   const PATHINDEX_COURSETEXT = 2;
   const PATHINDEX_YEAR = 3;
   const PATHINDEX_COURSE = 4;
   const PATHINDEX_12_WEEK = 5;
   const PATHINDEX_ONEDAY_DEMO = 5;
   const PATHINDEX_SHORT_DAY = 5;
   const PATHINDEX_12_DAY = 6;
   const PATHINDEX_SHORT_DEMO = 6;

   const PATHINDEX_12_DEMO = 7;


    public function CourseBooklets($CourseID, $Week = '-1',)
    {
        return array('error' => 'CourseBooklets method no longer valid', 'status' => 501);
    }

    public function BookletsByPath($PathID, $Week = '-1',)
    {


        if ($Week == -1) {
            $apipath = '/{apikey}/lists/{pathid}/booklets';
            $APIFields = ['{pathid}' => $PathID];
        } else {
            $apipath = '/{apikey}/lists/{pathid}/booklets/week/{bookletweek}';
            $APIFields = ['{pathid}' => $PathID,
                '{bookletweek}' => $Week];
        }
        return $this->CallAPI($apipath, $APIFields);

    }

    public function RecipeSearch($SearchString,)
    {
        $apipath = '/{apikey}/search/paths/{searchstring}';
        $APIFields = ['{searchstring}' => $SearchString];
        return $this->CallAPI($apipath, $APIFields);
    }

    public function RecipeSearchAll($SearchString,)
    {
        $apipath = '/{apikey}/search/{searchstring}';
        $APIFields = ['{searchstring}' => $SearchString];
        return $this->CallAPI($apipath, $APIFields);
    }

    public function RecipeSearchwithImages($SearchString,)
    {
        $apipath = '/{apikey}/search/paths/{searchstring}';
        $APIFields = ['{searchstring}' => $SearchString];
        $RecipeList = $this->CallAPI($apipath, $APIFields);
        foreach ($RecipeList->recipes as $key => $R) {
            $Rids[] = $R->VersionID;

        }
        $strList = implode(',', $Rids);
        $Images = $this->RecipeList_Images($strList);

        foreach ($Images->images as $key => $I) {

            $ImgCount = count($I);
            $RecipeList->recipes->$key->images = $I;
            $RecipeList->recipes->$key->images_count = $ImgCount;

        }
        return $RecipeList;
    }

    public function RecipeList_Images($RecipeIDList,)
    {
        $apipath = '/{apikey}/images/lists/{recipeidlist}';
        $APIFields = ['{recipeidlist}' => $RecipeIDList];
        $RecipeImageList = $this->CallAPI($apipath, $APIFields);
        return $RecipeImageList;
    }

    public function RecipeLists_ForCourseSelection($Year, $CourseType,)
    {
        $apipath = "/{apikey}/lists/preset/listforcourseselection/{courseyear}/{coursetype}";
        $APIFields = ['{coursetype}' => $CourseType, '{courseyear}' => $Year];
        return $this->CallAPI($apipath, $APIFields);
    }

    public function RecipeLists_SearchForCourseSelection($Year, $CourseType, $SearchString,)
    {
        $apipath = "/{apikey}/lists/preset/listforcourseselection/{courseyear}/{coursetype}/{searchstring}";
        $APIFields = ['{coursetype}' => $CourseType, '{courseyear}' => $Year, '{searchstring}' => $SearchString];
        return $this->CallAPI($apipath, $APIFields);
    }

    public function RecipeSearch_ForStudent($SearchString, $MetaBookingID,)
    {

        $apipath = '/{apikey}/search/forstudent/{metabookingid}/{searchstring}';
        $APIFields = ['{searchstring}' => $SearchString,
            '{metabookingid}' => $MetaBookingID];

        return $this->CallAPI($apipath, $APIFields);
    }

    public function RecipeInfo($RecipeGUID, $MetaBookingID = '000',)
    {
        $apipath = '/{apikey}/recipe/infowithurls/{recipeguid}/{metabookingid}';
        $fields = ['{recipeguid}' => $RecipeGUID, '{metabookingid}' => $MetaBookingID];
        return $this->CallAPI($apipath, $fields);
    }

    public function RecipeInfowithImages($RecipeGUID, $MetaBookingID = '000',)
    {
        $RecipeInfo = $this->RecipeInfo($RecipeGUID, $MetaBookingID);
        $apipath = '/{apikey}/images/list/{recipeid}';
        $APIFields = ['{recipeid}' => $RecipeInfo->recipe->VersionID];
        $RecipeImageList = $this->CallAPI($apipath, $APIFields);
        $RecipeInfo->images = $RecipeImageList->images;
        return $RecipeInfo;
    }

    public function UpdateList($ListID, $Updates,)
    {
        $apipath = '/{apikey}/lists/{listid}/set';
        $fields = ['{listid}' => $ListID];
        $PostData = $Updates;  //currently only CourseID is set.
        echo $apipath;
        print_r($PostData);
        return $this->CallAPI($apipath, $fields, $PostData);

    }

    public function PathInfoByPath($Path,)
    {
        $apipath = '/{apikey}/lists/searchone/{listsearch}';
        $fields = ['{listsearch}' => $Path];

        return $this->CallAPI($apipath, $fields);
    }

    public function PathsByPath($Path,)
    {
        // if path empty replace with path that will not match.
        // ideally no network call would be made at all.
        if (!$Path){
            $Path = '--none--';
        }
        $apipath = '/{apikey}/lists/bypath/{path}';
        $fields = ['{path}' => $Path];

        return $this->CallAPI($apipath, $fields);
    }

    public function PathsByCourse($CourseInfo, $Week, $Day, $AMPM,)
    {
        $path = $this->CourseRecipePath($CourseInfo, $Week, $Day, $AMPM);

        if ($path != "") {

            return $this->PathsByPath($path);
        }
        return json_encode([]);
    }

    public function PathByPathID($PathID,)
    {
        $apipath = '/{apikey}/lists/{listid}/full';
        $fields = ['{listid}' => $PathID];

        return $this->CallAPI($apipath, $fields);
    }

  /**
   * REturns list of recipes on a Path.  If recursive will
   * get all recipes below this level.
   * @param $PathID
   * @param $Recursive
   * @return array|mixed|object|\Psr\Http\Message\StreamInterface
   */
    public function RecipeList($PathID, $Recursive = false,){
      if (!$Recursive){
          return $this->PathByPathID($PathID);
      } else {
        $apipath = '/{apikey}/recipelists/{listid}/recurse';
        $fields = ['{listid}' => $PathID];
        return $this->CallAPI($apipath, $fields);
      }

    }


//------------------------------------------------------------------------------------------


    function CourseRecipePath($CourseInfo, $Week, $Day, $AMPM,)
    {

        if ($CourseInfo['CourseType'] == 1 || $CourseInfo['CourseType'] == 3) { // 12 week / long

            list($Year, $StartMonth) = explode(',', date('Y,M', strtotime($CourseInfo['FromDate'])));

            $path = "Lists\\Courses\\$Year\\12 Week $StartMonth%\\%Week $Week\\$Day%\\%$AMPM%";
            return $path;
        } else {
            return "";
        }
    }

  /**
     * Returns all paths one level below the path passed in.
     * @param $Path
     * @return object
     */
    public function BrowsePath($Path,)
    {
        $Browse = $this->PathsByPath($Path);

        if ($Browse->paths_count == 0){
            return (object) ['parentpath' => '', 'parent' => '', 'children' => [], 'children_count' => 0];
        }
        $PathLevel = $Browse->path->PathLevel;
        $NextPathLevel = $PathLevel + 1;

        $RetrievedPath = $Browse->path;


        if ($RetrievedPath->RecipeCount > 0 && $Browse->paths_count == 0) {
            $ListInfo = $this->PathByPathID($p->PathID);

            $Paths->path = $RetrievedPath;
            $Paths->recipes = $ListInfo->recipes;
            return $Paths;
        }

        $Paths = (object) ['parentpath' => $Path, 'parent' => $RetrievedPath,
                            'children' => [],
                            'children_count' => 0];

        foreach ($Browse->paths as $key => $p) {

            if ($p->PathLevel == $NextPathLevel) {
                $Paths->children[] = $p;
            }

            if ($Paths->parent->RecipeCount > 0) {
                $ListInfo = $this->PathByPathID($Paths->parent->PathID);
                $Paths->recipes = $ListInfo->recipes;
            }


        }
        $Paths->children_count = count($Paths->children);
        return $Paths;
    }

    public function BookletInfo($BookletGUID,){
        $apipath = '/{apikey}/booklet/{bookletguid}/info';
        $fields = ['{bookletguid}' => $BookletGUID];

        return $this->CallAPI($apipath, $fields);
    }


    public function BrowseZenPath($ZenPath,)
    {

      $RecipePath = $this->getListPath($ZenPath);
      return $this->BrowsePath($RecipePath);

    }

  /**
   * Zenlink is useful for intereacting with photos in folders
   * on zengallery.
   * @param $ZenLink
   * @return string
   */
    public function getListPath($ZenLink,){

    $ZenLink =    trim($ZenLink, '/');
    @list($Year,$Course,$Week,$Date,$tmp) = explode('/', $ZenLink);


    $Course = "12 Week " . $this->MonthName($Course);
    $Week = $this->WeekName($Week);

    if ($Week == ''){$RecipeLink = 'None';}else {
    $DayofWeek = date('l',strtotime(urldecode($Date)));

    //Get list link, no % after week, may bec aught out by extra space, but is needed to avoid 1, 10, 11, 12
    $RecipeLink = "Lists\\Courses\\$Year\\$Course%\\%Week $Week\\%$DayofWeek%\\";

  }
    return $RecipeLink;

  }

  /**
   * Return full month string for course
   * @param $CourseNameString
   * @return string
   */
  public function MonthName($CourseNameString,){

    if (strpos($CourseNameString, 'Jan') != false){
      return 'January';
    }

    if (strpos($CourseNameString, 'Apr') != false){
      return 'April';
    }

    if (strpos($CourseNameString, 'May') != false){
      return 'May';
    }

    if (strpos($CourseNameString, 'Sep') != false){
      return 'September';
    }

    return '';
  }

  public function WeekName($WeekString,){

      @list($tmp,$WeekNo)  = explode('Week',$WeekString);

    return $WeekNo;
  }

  public function RecipeList_from_ids( iterable $recipe_id_list ) {

        $apipath = '/{apikey}/recipelist/recipeidlist/{recipeidlist}';
        $fields = ['{recipeidlist}' => collect($recipe_id_list)->join(',')];

        // if 0 items, skip call.
        if ( count($recipe_id_list) === 0 ){
          return (object) ['recipes_count' => 0, 'recipes' => []];
        }


        return $this->CallAPI($apipath, $fields);
  }



    /**
     * This method returns the correct Document URL for specific doctypes.
     * @param $VersionIDGUID
     * @param $doctype
     * @param $Title
     * @param $MetaBookingID
     * @return string
     */
    public  function RecipeDocumentURL(String $VersionIDGUID, String $doctype = 'html',  String $MetaBookingID = '000', ?String $Title =  'Recipe',) {
      $endRoute = $this->Replacer("/recipe/$doctype/$MetaBookingID/" . $VersionIDGUID .'/' . $Title ,
              [
                '{VersionIDGUID}' => $VersionIDGUID,
                '{doctype}' => $doctype,
                'MetaBookingID' => $MetaBookingID,
              ] );
        return $this->BuildURLString($endRoute);
    }


}

