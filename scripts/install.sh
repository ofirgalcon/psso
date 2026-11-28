#!/bin/bash

# psso controller
CTL="${BASEURL}index.php?/module/psso/"

# Get the scripts in the proper directories
"${CURL[@]}" "${CTL}get_script/psso.py" -o "${MUNKIPATH}preflight.d/psso"

# Check exit status of curl
if [ $? = 0 ]; then
	# Make executable
	chmod a+x "${MUNKIPATH}preflight.d/psso"

	# Set preference to include this file in the preflight check
	setreportpref "psso" "${CACHEPATH}psso.plist"

else
	echo "Failed to download all required components!"
	rm -f "${MUNKIPATH}preflight.d/psso"

	# Signal that we had an error
	ERR=1
fi

