#!/bin/bash
cd /home/public
source /home/protected/deploy_secrets.sh

while true
do
	if [ -f dumbdeploy ]
	then
		rm dumbdeploy
		git pull
		curl \
			-X POST \
			--json "{\"content\":\"Deployed commit $(git rev-parse --short HEAD).\"}" \
			"$DEPLOY_WEBHOOK"
	fi
	sleep 10
done
